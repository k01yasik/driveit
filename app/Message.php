<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $fillable = [
        'user_id',
        'friend_id',
        'text',
        'new',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'friend_id' => 'integer',
        'new' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function friend(): BelongsTo
    {
        return $this->belongsTo(User::class, 'friend_id');
    }

    public function getFormattedCreatedAtAttribute(): string
    {
        return $this->created_at->locale('ru')->isoFormat('D MMMM, YYYY HH:mm');
    }
}
