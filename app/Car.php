<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Car extends Model
{
    protected $fillable = ['make', 'model', 'year', 'body', 'engine_volume', 'power_hp', 'is_primary', 'album_id'];

    protected $casts = [
        'year' => 'integer',
        'engine_volume' => 'float',
        'power_hp' => 'integer',
        'is_primary' => 'boolean',
        'odometer_km' => 'integer',
    ];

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
