<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Жалоба участника на публикацию, комментарий или пользователя.
 */
class Report extends Model
{
    public const STATUS_NEW = 'new';
    public const STATUS_REVIEWING = 'reviewing';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_NEW => 'Новая',
        self::STATUS_REVIEWING => 'На проверке',
        self::STATUS_CONFIRMED => 'Подтверждена',
        self::STATUS_REJECTED => 'Отклонена',
    ];

    public const REASONS = [
        'spam' => 'Спам',
        'insult' => 'Оскорбление',
        'ad' => 'Скрытая реклама',
        'duplicate' => 'Дубликат',
        'route_error' => 'Ошибка в маршруте',
        'plagiarism' => 'Чужие фотографии',
        'other' => 'Другое',
    ];

    public const TYPES = [
        'post' => 'Публикация',
        'comment' => 'Комментарий',
        'user' => 'Пользователь',
    ];

    public const TYPE_CLASSES = [
        'post' => Post::class,
        'comment' => Comment::class,
        'user' => User::class,
    ];

    protected $fillable = [
        'user_id',
        'reportable_type',
        'reportable_id',
        'reason',
        'description',
        'status',
        'moderator_id',
        'resolution',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderator_id');
    }

    public function reportable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Короткий тип объекта (post / comment / user).
     */
    public function typeKey(): string
    {
        $key = array_search($this->reportable_type, self::TYPE_CLASSES, true);

        return is_string($key) ? $key : (string) $this->reportable_type;
    }

    /**
     * Объект жалобы, загруженный по короткому типу.
     */
    public function target(): ?Model
    {
        $class = self::TYPE_CLASSES[$this->typeKey()] ?? null;

        return $class === null ? null : $class::find($this->reportable_id);
    }

    /**
     * Автор объекта жалобы (для блокировки нарушителя).
     */
    public function targetAuthorId(): ?int
    {
        $target = $this->target();

        if ($target instanceof User) {
            return $target->id;
        }

        return $target !== null ? (int) $target->user_id : null;
    }

    public function scopeOpen($query)
    {
        return $query->whereIn('status', [self::STATUS_NEW, self::STATUS_REVIEWING]);
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? (string) $this->reason;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            self::STATUS_NEW => 'warning',
            self::STATUS_REVIEWING => 'scheduled',
            self::STATUS_CONFIRMED => 'success',
            default => 'neutral',
        };
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->typeKey()] ?? (string) $this->reportable_type;
    }
}
