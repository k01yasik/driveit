<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $post_id
 * @property string $message
 * @property bool $is_verified
 * @property string $status
 * @property int|null $moderated_by
 * @property Carbon|null $moderated_at
 * @property string|null $moderation_reason
 * @property int $level
 * @property int|null $parent_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 * @property-read Post $post
 */
class Comment extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_HIDDEN = 'hidden';
    public const STATUS_SPAM = 'spam';

    public const STATUSES = [
        self::STATUS_PENDING => 'На проверке',
        self::STATUS_PUBLISHED => 'Опубликовано',
        self::STATUS_HIDDEN => 'Скрыт',
        self::STATUS_SPAM => 'Спам',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'level' => 'integer',
        'parent_id' => 'integer',
        'moderated_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Comment $comment): void {
            if (! array_key_exists('status', $comment->getAttributes()) || $comment->status === null) {
                $comment->status = $comment->is_verified ? self::STATUS_PUBLISHED : self::STATUS_PENDING;
            }
        });

        static::saving(function (Comment $comment): void {
            // is_verified — публичный флаг сайта, status — расширенное состояние модерации.
            if ($comment->isDirty('status') && ! $comment->isDirty('is_verified')) {
                $comment->is_verified = $comment->status === self::STATUS_PUBLISHED;
            } elseif ($comment->isDirty('is_verified') && ! $comment->isDirty('status')) {
                $comment->status = $comment->is_verified
                    ? self::STATUS_PUBLISHED
                    : (in_array($comment->status, [self::STATUS_PENDING, self::STATUS_HIDDEN, self::STATUS_SPAM], true)
                        ? $comment->status
                        : self::STATUS_PENDING);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    public function scopeUnverified($query)
    {
        return $query->where('is_verified', false);
    }

    public function scopeWithStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            self::STATUS_PUBLISHED => 'success',
            self::STATUS_PENDING => 'warning',
            self::STATUS_HIDDEN => 'neutral',
            self::STATUS_SPAM => 'danger',
            default => 'neutral',
        };
    }

    public function getCreatedAtAttribute($value): string
    {
        return Carbon::parse($value)
            ->locale('ru')
            ->diffForHumans(null, false, false, 1);
    }
}
