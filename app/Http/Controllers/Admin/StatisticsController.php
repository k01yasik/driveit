<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\GoogleAnalyticsService;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    private const DEMO_LABELS = ['14 дек', '15 дек', '16 дек', '17 дек', '18 дек', '19 дек', '20 дек'];

    private const DEMO_CURRENT = [2600, 2850, 2520, 3650, 3350, 4100, 4870];

    private const DEMO_PREVIOUS = [1950, 2080, 2180, 2380, 2520, 2920, 3480];

    public function index(GoogleAnalyticsService $googleAnalyticsService): View
    {
        $analytics = $googleAnalyticsService->getDashboardData();
        $attendance = $this->buildAttendance($analytics);

        $kpi = [
            ['label' => 'Посетители', 'value' => '24 860', 'delta' => '+12%', 'icon' => 'users', 'tone' => 'purple'],
            ['label' => 'Просмотры', 'value' => '78 420', 'delta' => '+18%', 'icon' => 'eye', 'tone' => 'blue'],
            ['label' => 'Новые участники', 'value' => '348', 'delta' => '+8%', 'icon' => 'user-plus', 'tone' => 'green'],
            ['label' => 'Среднее время', 'value' => '3 мин 42 с', 'delta' => '+5%', 'icon' => 'clock', 'tone' => 'orange'],
        ];

        $trafficSources = [
            ['label' => 'Поиск', 'percent' => 46, 'color' => '#8250E8'],
            ['label' => 'Прямые', 'percent' => 26, 'color' => '#149EEA'],
            ['label' => 'Соцсети', 'percent' => 18, 'color' => '#FF982B'],
            ['label' => 'Ссылки', 'percent' => 10, 'color' => '#12B8BC'],
        ];

        $trafficSummary = collect($trafficSources)
            ->map(fn (array $source): string => $source['label'] . ' — ' . $source['percent'] . '%')
            ->implode(', ');

        $popularPosts = [
            [
                'title' => 'BMW E46: на что смотреть',
                'type' => 'Бортжурнал',
                'image' => 'post-1.jpg',
                'views' => '8 420',
                'likes' => '326',
                'comments' => '84',
            ],
            [
                'title' => 'По Карелии на машине',
                'type' => 'Маршрут',
                'image' => 'post-2.jpg',
                'views' => '6 750',
                'likes' => '284',
                'comments' => '62',
            ],
            [
                'title' => 'Выбор зимних шин',
                'type' => 'Статья',
                'image' => 'post-3.jpg',
                'views' => '5 180',
                'likes' => '213',
                'comments' => '48',
            ],
            [
                'title' => 'Первый сезон на MX-5',
                'type' => 'Бортжурнал',
                'image' => 'post-4.jpg',
                'views' => '4 360',
                'likes' => '195',
                'comments' => '37',
            ],
        ];

        $devices = [
            ['label' => 'Смартфоны', 'percent' => 68, 'icon' => 'smartphone', 'tone' => 'purple'],
            ['label' => 'Компьютеры', 'percent' => 27, 'icon' => 'monitor', 'tone' => 'blue'],
            ['label' => 'Планшеты', 'percent' => 5, 'icon' => 'tablet', 'tone' => 'orange'],
        ];

        return view('admin.statistics.index', compact(
            'analytics',
            'attendance',
            'kpi',
            'trafficSources',
            'trafficSummary',
            'popularPosts',
            'devices',
        ));
    }

    /**
     * @param array<string, mixed> $analytics
     * @return array{labels: list<string>, current: list<int>, previous: list<int>}
     */
    private function buildAttendance(array $analytics): array
    {
        $dates = $analytics['datesQuery'] ?? null;
        $users = $analytics['usersQuery'] ?? null;

        if (is_array($dates) && is_array($users) && min(count($dates), count($users)) >= 14) {
            $dates = array_values($dates);
            $users = array_values($users);

            return [
                'labels' => array_map(fn ($date): string => $this->formatChartDate((string) $date), array_slice($dates, -7)),
                'current' => array_map('intval', array_slice($users, -7)),
                'previous' => array_map('intval', array_slice($users, -14, 7)),
            ];
        }

        return [
            'labels' => self::DEMO_LABELS,
            'current' => self::DEMO_CURRENT,
            'previous' => self::DEMO_PREVIOUS,
        ];
    }

    private function formatChartDate(string $value): string
    {
        $months = [
            1 => 'янв', 2 => 'фев', 3 => 'мар', 4 => 'апр', 5 => 'мая', 6 => 'июн',
            7 => 'июл', 8 => 'авг', 9 => 'сен', 10 => 'окт', 11 => 'ноя', 12 => 'дек',
        ];

        try {
            $date = Carbon::parse($value);

            return $date->day . ' ' . $months[$date->month];
        } catch (\Throwable) {
            return $value;
        }
    }
}
