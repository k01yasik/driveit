<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Spatie\Analytics\Facades\Analytics;
use Spatie\Analytics\OrderBy;
use Spatie\Analytics\Period;

/**
 * Данные Google Analytics 4 для админки: скользящий период (последние N дней)
 * и такой же период перед ним для сравнения. Показатели — activeUsers,
 * screenPageViews, sessions, averageSessionDuration; разбивки — каналы трафика,
 * устройства и просмотры страниц. Каждый отчёт запрашивается независимо:
 * падение одного не ломает остальные.
 */
class GoogleAnalyticsService
{
    /**
     * @return array<string, mixed> пустой массив, если GA не настроен или все отчёты упали
     */
    public function getDashboardData(?Carbon $start = null, ?Carbon $end = null): array
    {
        if (blank(config('analytics.property_id'))) {
            return [];
        }

        $credentials = config('analytics.service_account_credentials_json');
        if (! is_array($credentials) && (! is_string($credentials) || ! is_file($credentials) || ! is_readable($credentials))) {
            Log::warning('Google Analytics dashboard credentials are unavailable.');

            return [];
        }

        $end = ($end ?? now())->copy();
        $start = ($start ?? $end->copy()->subDays(6))->copy()->startOfDay();
        $end = $end->copy()->endOfDay();

        $days = (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1;
        $previousEnd = $start->copy()->subDay();
        $previousStart = $previousEnd->copy()->subDays($days - 1);

        $currentPeriod = Period::create($start, $end);
        $previousPeriod = Period::create($previousStart, $previousEnd);

        $reports = [
            'daily' => fn () => $this->daily($currentPeriod),
            'previousDaily' => fn () => $this->previousDaily($previousPeriod),
            'totals' => fn () => $this->totals($currentPeriod),
            'previousTotals' => fn () => $this->totals($previousPeriod),
            'sources' => fn () => $this->dimensionReport($currentPeriod, 'sessions', 'sessionDefaultChannelGroup', 'label', 10),
            'devices' => fn () => $this->dimensionReport($currentPeriod, 'sessions', 'deviceCategory', 'label', 10),
            'pages' => fn () => $this->dimensionReport($currentPeriod, 'screenPageViews', 'pagePath', 'path', 20),
        ];

        $data = [];
        foreach ($reports as $name => $fetch) {
            try {
                $data[$name] = $fetch();
            } catch (\Throwable $exception) {
                Log::warning('Google Analytics dashboard report failed.', [
                    'report' => $name,
                    'exception' => $exception::class,
                    'code' => $exception->getCode(),
                ]);
            }
        }

        $current = $data['totals'] ?? null;
        $previous = $data['previousTotals'] ?? null;
        if ($current === null && $previous === null && ! isset($data['daily'])) {
            return [];
        }

        return [
            'period' => [
                'start' => $start->format('Y-m-d'),
                'end' => $end->format('Y-m-d'),
                'days' => $days,
            ],
            'datesQuery' => $data['daily']['dates'] ?? [],
            'usersQuery' => $data['daily']['users'] ?? [],
            'viewsQuery' => $data['daily']['views'] ?? [],
            'sessionsQuery' => $data['daily']['sessions'] ?? [],
            'previousUsersQuery' => $data['previousDaily'] ?? [],
            'current' => $current,
            'previous' => $previous,
            'sourcesQuery' => $data['sources'] ?? [],
            'devicesQuery' => $data['devices'] ?? [],
            'pagesQuery' => $data['pages'] ?? [],
        ];
    }

    /**
     * @return array{dates:list<string>,users:list<int>,views:list<int>,sessions:list<int>}
     */
    private function daily(Period $period): array
    {
        $rows = Analytics::get(
            period: $period,
            metrics: ['activeUsers', 'screenPageViews', 'sessions'],
            dimensions: ['date'],
            maxResults: 100,
            orderBy: [OrderBy::dimension('date', false)],
        );

        return [
            'dates' => $rows->map(fn (array $row): string => Carbon::parse($row['date'])->format('Y-m-d'))->values()->all(),
            'users' => $rows->map(fn (array $row): int => (int) $row['activeUsers'])->values()->all(),
            'views' => $rows->map(fn (array $row): int => (int) $row['screenPageViews'])->values()->all(),
            'sessions' => $rows->map(fn (array $row): int => (int) $row['sessions'])->values()->all(),
        ];
    }

    /**
     * @return list<int>
     */
    private function previousDaily(Period $period): array
    {
        $rows = Analytics::get(
            period: $period,
            metrics: ['activeUsers'],
            dimensions: ['date'],
            maxResults: 100,
            orderBy: [OrderBy::dimension('date', false)],
        );

        return $rows->map(fn (array $row): int => (int) $row['activeUsers'])->values()->all();
    }

    /**
     * @return array{users:int,views:int,sessions:int,avgDuration:float}|null
     */
    private function totals(Period $period): ?array
    {
        $rows = Analytics::get(
            period: $period,
            metrics: ['activeUsers', 'screenPageViews', 'sessions', 'averageSessionDuration'],
            dimensions: [],
            maxResults: 1,
            orderBy: [],
        );

        $row = $rows->first();
        if (! is_array($row)) {
            return null;
        }

        return [
            'users' => (int) ($row['activeUsers'] ?? 0),
            'views' => (int) ($row['screenPageViews'] ?? 0),
            'sessions' => (int) ($row['sessions'] ?? 0),
            'avgDuration' => (float) ($row['averageSessionDuration'] ?? 0),
        ];
    }

    /**
     * @return list<array<string, string|int>>
     */
    private function dimensionReport(Period $period, string $metric, string $dimension, string $key, int $limit): array
    {
        $rows = Analytics::get(
            period: $period,
            metrics: [$metric],
            dimensions: [$dimension],
            maxResults: $limit,
            orderBy: [OrderBy::metric($metric, true)],
        );

        return $rows->map(fn (array $row): array => [
            $key => (string) ($row[$dimension] ?? ''),
            'value' => (int) ($row[$metric] ?? 0),
        ])->values()->all();
    }
}
