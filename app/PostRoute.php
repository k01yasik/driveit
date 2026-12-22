<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Характеристики маршрута (публикация категории «Маршруты»).
 *
 * @property int $id
 * @property int $post_id
 * @property string|null $start_location
 * @property string|null $end_location
 * @property int|null $distance_km
 * @property int|null $duration_minutes
 * @property string|null $region
 * @property string|null $road_type
 * @property string|null $coordinates
 */
class PostRoute extends Model
{
    public const ROAD_TYPES = [
        'asphalt' => 'Асфальт',
        'gravel' => 'Гравий',
        'mixed' => 'Смешанный',
        'offroad' => 'Бездорожье',
    ];

    protected $fillable = [
        'post_id',
        'start_location',
        'end_location',
        'distance_km',
        'duration_minutes',
        'region',
        'road_type',
        'coordinates',
    ];

    protected $casts = [
        'distance_km' => 'integer',
        'duration_minutes' => 'integer',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function cities(): string
    {
        $start = trim((string) $this->start_location);
        $end = trim((string) $this->end_location);

        if ($start === '' && $end === '') {
            return '—';
        }
        if ($start === '') {
            return $end;
        }
        if ($end === '') {
            return $start;
        }

        return $start . ' — ' . $end;
    }

    public function lengthLabel(): string
    {
        return $this->distance_km !== null && $this->distance_km > 0
            ? number_format((int) $this->distance_km, 0, ',', ' ') . ' км'
            : '—';
    }

    public function durationLabel(): string
    {
        if ($this->duration_minutes === null || $this->duration_minutes <= 0) {
            return '—';
        }

        $minutes = (int) $this->duration_minutes;
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        if ($hours === 0) {
            return $rest . ' мин';
        }

        return $rest > 0 ? $hours . ' ч ' . $rest . ' мин' : $hours . ' ч';
    }

    public function roadTypeLabel(): string
    {
        return self::ROAD_TYPES[$this->road_type ?? ''] ?? '—';
    }
}
