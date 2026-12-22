<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * История изменений robots.txt.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $content
 */
class RobotsHistory extends Model
{
    protected $table = 'robots_history';

    protected $fillable = ['user_id', 'content'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
