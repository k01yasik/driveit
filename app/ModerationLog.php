<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Журнал действий модераторов и администраторов.
 */
class ModerationLog extends Model
{
    protected $fillable = ['moderator_id', 'action', 'subject_type', 'subject_id', 'details'];

    protected $casts = [
        'details' => 'array',
    ];

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderator_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
