<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Car extends Model
{
    public const JOURNAL_ACTIVE = 'active';
    public const JOURNAL_PENDING = 'pending';
    public const JOURNAL_HIDDEN = 'hidden';
    public const JOURNAL_ARCHIVED = 'archived';

    public const JOURNAL_STATUSES = [
        self::JOURNAL_ACTIVE => ['Активен', 'success'],
        self::JOURNAL_PENDING => ['На проверке', 'warning'],
        self::JOURNAL_HIDDEN => ['Скрыт', 'neutral'],
        self::JOURNAL_ARCHIVED => ['В архиве', 'neutral'],
    ];

    protected $fillable = [
        'user_id', 'make', 'model', 'year', 'body', 'engine_volume', 'power_hp', 'is_primary', 'album_id',
        'odometer_km', 'journal_status', 'journal_moderated_by', 'journal_moderated_at', 'journal_reason',
    ];

    /**
     * @return array{0:string,1:string} [подпись, тон бейджа]
     */
    public static function journalMeta(?string $status): array
    {
        return self::JOURNAL_STATUSES[$status ?? ''] ?? self::JOURNAL_STATUSES[self::JOURNAL_ACTIVE];
    }

    protected $casts = [
        'year' => 'integer',
        'engine_volume' => 'float',
        'power_hp' => 'integer',
        'is_primary' => 'boolean',
        'odometer_km' => 'integer',
        'journal_moderated_at' => 'datetime',
    ];

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'journal_moderated_by');
    }

    public function maintenanceReminders(): HasMany
    {
        return $this->hasMany(MaintenanceReminder::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Записи бортжурнала — публикации, привязанные к автомобилю через posts.car_id.
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }
}
