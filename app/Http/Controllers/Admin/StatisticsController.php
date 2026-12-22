<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Post;
use App\Services\GoogleAnalyticsService;
use App\Support\AnalyticsPeriod;
use App\Support\AttendanceChart;
use App\Support\PostType;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatisticsController extends Controller
{
    private const SOURCE_LABELS = [
        'Organic Search' => 'Поиск',
        'Direct' => 'Прямые',
        'Organic Social' => 'Соцсети',
        'Referral' => 'Ссылки',
        'Paid Search' => 'Платная реклама',
        'Paid Social' => 'Платная реклама',
        'Email' => 'Email',
        'Unassigned' => 'Другое',
    ];

    private const COLORS = ['#8250E8', '#149EEA', '#FF982B', '#12B8BC', '#E8508A', '#8BC34A'];

    private const DEVICES = [
        'mobile' => ['label' => 'Смартфоны', 'icon' => 'smartphone', 'tone' => 'purple'],
        'desktop' => ['label' => 'Компьютеры', 'icon' => 'monitor', 'tone' => 'blue'],
        'tablet' => ['label' => 'Планшеты', 'icon' => 'tablet', 'tone' => 'orange'],
    ];

    public function index(Request $request, GoogleAnalyticsService $googleAnalyticsService): View
    {
        return view('admin.statistics.index', $this->buildReport($request, $googleAnalyticsService));
    }

    public function export(Request $request, GoogleAnalyticsService $googleAnalyticsService): StreamedResponse
    {
        $data = $this->buildReport($request, $googleAnalyticsService);
        $filename = 'statistics-'
            . $data['period']['start']->format('Y-m-d') . '-'
            . $data['period']['end']->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($data): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            $put = static function (array $row) use ($out): void {
                fputcsv($out, $row, ';');
            };

            $put(['Период', $data['periodLabel']]);
            $put([]);
            $put(['Показатель', 'Значение', 'Изменение']);
            foreach ($data['kpi'] as $item) {
                $put([$item['label'], $item['value'], $item['delta']]);
            }

            $put([]);
            $put(['Посещаемость', 'Пользователи', 'Предыдущий период']);
            foreach (($data['attendance']['labels'] ?? []) as $index => $label) {
                $put([
                    $label,
                    $data['attendance']['current'][$index] ?? '',
                    $data['attendance']['previous'][$index] ?? '',
                ]);
            }

            $put([]);
            $put(['Источник трафика', 'Доля, %']);
            foreach ($data['trafficSources'] as $source) {
                $put([$source['label'], $source['percent']]);
            }

            $put([]);
            $put(['Устройство', 'Доля, %']);
            foreach ($data['devices'] as $device) {
                $put([$device['label'], $device['percent']]);
            }

            $put([]);
            $put(['Популярные публикации', 'Тип', 'Просмотры', 'Лайки', 'Комментарии']);
            foreach ($data['popularPosts'] as $post) {
                $put([$post['title'], $post['type'], $post['views'], $post['likes'], $post['comments']]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReport(Request $request, GoogleAnalyticsService $googleAnalyticsService): array
    {

        $period = AnalyticsPeriod::resolve($request->query('period'), null, $request->query('from'), $request->query('to'));
        $analytics = $googleAnalyticsService->getDashboardData($period['start'], $period['end']);
        $attendance = AttendanceChart::build($analytics);

        $current = $analytics['current'] ?? null;
        $previous = $analytics['previous'] ?? null;
        $newUsers = User::query()->whereBetween('created_at', [$period['start'], $period['end']])->count();
        $previousNewUsers = User::query()->whereBetween('created_at', [$period['previousStart'], $period['previousEnd']])->count();

        $kpi = [
            [
                'label' => 'Посетители',
                'value' => AnalyticsPeriod::number($current['users'] ?? null),
                'delta' => AnalyticsPeriod::delta($current['users'] ?? null, $previous['users'] ?? null),
                'icon' => 'users',
                'tone' => 'purple',
            ],
            [
                'label' => 'Просмотры',
                'value' => AnalyticsPeriod::number($current['views'] ?? null),
                'delta' => AnalyticsPeriod::delta($current['views'] ?? null, $previous['views'] ?? null),
                'icon' => 'eye',
                'tone' => 'blue',
            ],
            [
                'label' => 'Сеансы',
                'value' => AnalyticsPeriod::number($current['sessions'] ?? null),
                'delta' => AnalyticsPeriod::delta($current['sessions'] ?? null, $previous['sessions'] ?? null),
                'icon' => 'bar-chart',
                'tone' => 'green',
            ],
            [
                'label' => 'Новые участники',
                'value' => AnalyticsPeriod::number($newUsers),
                'delta' => AnalyticsPeriod::delta($newUsers, $previousNewUsers),
                'icon' => 'user-plus',
                'tone' => 'green',
            ],
            [
                'label' => 'Среднее время',
                'value' => AnalyticsPeriod::duration($current['avgDuration'] ?? null),
                'delta' => AnalyticsPeriod::delta($current['avgDuration'] ?? null, $previous['avgDuration'] ?? null),
                'icon' => 'clock',
                'tone' => 'orange',
            ],
        ];

        $trafficSources = $this->trafficSources($analytics['sourcesQuery'] ?? []);
        $trafficSummary = collect($trafficSources)
            ->map(fn (array $source): string => $source['label'] . ' — ' . $source['percent'] . '%')
            ->implode(', ');
        $popularPosts = $this->popularPosts($period);
        $devices = $this->devices($analytics['devicesQuery'] ?? []);

        $periods = AnalyticsPeriod::options();
        $periodLabel = AnalyticsPeriod::label($period['start'], $period['end']);

        return [
            'analytics' => $analytics,
            'attendance' => $attendance,
            'kpi' => $kpi,
            'trafficSources' => $trafficSources,
            'trafficSummary' => $trafficSummary,
            'popularPosts' => $popularPosts,
            'devices' => $devices,
            'period' => $period,
            'periods' => $periods,
            'periodLabel' => $periodLabel,
        ];
        }

    /**
     * @param list<array{label:string,value:int}> $rows
     * @return list<array{label:string,percent:int,color:string}>
     */
    private function trafficSources(array $rows): array
    {
        $total = array_sum(array_column($rows, 'value'));
        if ($total <= 0) {
            return [];
        }

        $sources = [];
        foreach (array_values($rows) as $index => $row) {
            $sources[] = [
                'label' => self::SOURCE_LABELS[$row['label']] ?? ($row['label'] !== '' ? $row['label'] : 'Другое'),
                'percent' => (int) round($row['value'] / $total * 100),
                'color' => self::COLORS[$index % count(self::COLORS)],
            ];
        }

        // Сумма округлений может дать 99 или 101 — корректируем последний сегмент.
        if ($sources !== []) {
            $diff = 100 - array_sum(array_column($sources, 'percent'));
            $lastIndex = count($sources) - 1;
            $sources[$lastIndex]['percent'] = max(0, $sources[$lastIndex]['percent'] + $diff);
        }

        return $sources;
    }

    /**
     * @param list<array{label:string,value:int}> $rows
     * @return list<array{label:string,percent:int,icon:string,tone:string}>
     */
    private function devices(array $rows): array
    {
        $total = array_sum(array_column($rows, 'value'));
        if ($total <= 0) {
            return [];
        }

        $devices = [];
        foreach ($rows as $row) {
            $meta = self::DEVICES[$row['label']] ?? [
                'label' => ucfirst($row['label'] !== '' ? $row['label'] : 'Другое'),
                'icon' => 'monitor',
                'tone' => 'blue',
            ];
            $devices[] = [
                'label' => $meta['label'],
                'percent' => (int) round($row['value'] / $total * 100),
                'icon' => $meta['icon'],
                'tone' => $meta['tone'],
            ];
        }

        if ($devices !== []) {
            $diff = 100 - array_sum(array_column($devices, 'percent'));
            $lastIndex = count($devices) - 1;
            $devices[$lastIndex]['percent'] = max(0, $devices[$lastIndex]['percent'] + $diff);
        }

        return $devices;
    }

    /**
     * @return list<array{title:string,type:string,image:string,views:string,likes:string,comments:string,url:string}>
     */
    private function popularPosts(array $period): array
    {
        $categoryMap = Collection::make(PostType::categoryMap());

        try {
            $viewsByPost = \Illuminate\Support\Facades\DB::table('post_views_daily')
                ->whereBetween('view_date', [$period['start']->toDateString(), $period['end']->toDateString()])
                ->groupBy('post_id')
                ->selectRaw('post_id, SUM(views) as period_views')
                ->pluck('period_views', 'post_id');
        } catch (\Throwable) {
            $viewsByPost = collect();
        }

        if ($viewsByPost->isEmpty()) {
            return [];
        }

        return Post::query()
            ->published()
            ->whereIn('id', $viewsByPost->keys()->all())
            ->with(['categories'])
            ->withCount([
                'rating as likes_count' => fn ($query) => $query->where('rating', 1),
                'comments as comments_count' => fn ($query) => $query->verified(),
            ])
            ->get()
            ->sortByDesc(fn (Post $post): int => (int) ($viewsByPost[$post->id] ?? 0))
            ->take(4)
            ->values()
            ->map(fn (Post $post): array => [
                'title' => (string) ($post->name ?: $post->title),
                'type' => PostType::label($post, $categoryMap),
                'image' => $post->image_path ? asset($post->image_path) : asset(Post::PLACEHOLDER_IMAGE),
                'views' => AnalyticsPeriod::number((int) ($viewsByPost[$post->id] ?? 0)),
                'likes' => AnalyticsPeriod::number((int) ($post->likes_count ?? 0)),
                'comments' => AnalyticsPeriod::number((int) ($post->comments_count ?? 0)),
                'url' => route('admin.posts.show', ['id' => $post->id]),
            ])
            ->all();
    }
}
