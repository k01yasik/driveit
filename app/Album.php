<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Album extends Model
{
    public const POSTS_NAME = 'posts';

    protected $fillable = ['name', 'path', 'cover', 'user_id'];

    public function isPostAlbum(): bool
    {
        return strtolower($this->name) === self::POSTS_NAME;
    }

    public function getCoverUrlAttribute(): string
    {
        return $this->cover ?: ($this->attributes['last_image_url'] ?? null) ?: asset('images/rd/photo/profile-road.webp');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(Image::class);
    }
}
