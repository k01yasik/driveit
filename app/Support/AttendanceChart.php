<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Данные графика посещаемости из ответа GoogleAnalyticsService.
 */
final class AttendanceChart
{
    private const MONTHS = [
        1 => 'янв', 2 => 'фев', 3 => 'мар', 4 => 'апр', 5 => 'мая', 6 => 'июн',
        7 => 'июл', 8 => 'авг', 9 => 'сен', 10 => 'окт', 11 => 'ноя', 12 => 'дек',
    ];

    /**
     * @param array<string, mixed> $analytics
     * @return array{labels: list<string>, current: list<int>, previous: list<int>}
     */
    public static function build(array $analytics): array
    {
        $dates = array_values($analytics['datesQuery'] ?? []);
        $users = array_values($analytics['usersQuery'] ?? []);
        $previous = array_values($analytics['previousUsersQuery'] ?? []);

        if ($dates === [] || $users === []) {
            return ['labels' => [], 'current' => [], 'previous' => []];
        }

        return [
            'labels' => array_map(static fn ($date): string => self::formatDate((string) $date), $dates),
            'current' => array_map('intval', $users),
            'previous' => array_map('intval', $previous),
        ];
    }

    public static function formatDate(string $value): string
    {
        try {
            $date = Carbon::parse($value);

            return $date->day . ' ' . (self::MONTHS[$date->month] ?? '');
        } catch (\Throwable) {
            return $value;
        }
    }
}
