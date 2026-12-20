<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CommentService;
use App\Services\GoogleAnalyticsService;
use App\Services\PostDashboardService;
use App\Services\SeoService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class OverviewController extends Controller
{
    private const DEMO_LABELS = ['14 дек', '15 дек', '16 дек', '17 дек', '18 дек', '19 дек', '20 дек'];

    private const DEMO_CURRENT = [2600, 2850, 2520, 3650, 3350, 4100, 4870];

    private const DEMO_PREVIOUS = [1950, 2080, 2180, 2380, 2520, 2920, 3480];

    public function __construct(
        private SeoService $seoService,
        private UserService $userService,
        private PostDashboardService $postDashboardService,
        private CommentService $commentService,
    ) {}

    public function index(Request $request, GoogleAnalyticsService $googleAnalyticsService)
    {
        $seo = $this->seoService->getSeoData($request);
        $posts = $this->postDashboardService->getPostDashboard();
        $commentsVerified = $this->commentService->getCommentsVerifiedCount();
        $commentsNotVerified = $this->commentService->getCommentsNotVerifiedCount();
        $commentsAll = $commentsVerified + $commentsNotVerified;
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $activeItem = $this->seoService->getRouteName($request);
        $analytics = $googleAnalyticsService->getDashboardData();

        $attendance = $this->buildAttendance($analytics);

        $kpi = [
            ['label' => 'Посетители', 'value' => '24 860', 'delta' => '+12%', 'icon' => 'users', 'tone' => 'purple'],
            ['label' => 'Новые участники', 'value' => '348', 'delta' => '+8%', 'icon' => 'user-plus', 'tone' => 'green'],
            ['label' => 'Публикации', 'value' => '126', 'delta' => '+15%', 'icon' => 'file-text', 'tone' => 'orange'],
            ['label' => 'Комментарии', 'value' => '1 284', 'delta' => '+9%', 'icon' => 'message-square', 'tone' => 'blue'],
        ];

        $moderation = [
            'comments' => $commentsNotVerified,
            'posts' => 4,
            'reports' => 3,
        ];
        $moderation['total'] = array_sum($moderation);

        $recentPosts = [
            [
                'title' => 'BMW E46: на что смотреть',
                'author' => 'Михаил Орлов',
                'status' => 'Опубликовано',
                'tone' => 'success',
                'time' => '14:32',
                'datetime' => '2026-12-20T14:32:00+03:00',
                'image' => 'post-1.jpg',
            ],
            [
                'title' => 'По Карелии на машине',
                'author' => 'Алина Ветрова',
                'status' => 'На проверке',
                'tone' => 'warning',
                'time' => '13:48',
                'datetime' => '2026-12-20T13:48:00+03:00',
                'image' => 'post-2.jpg',
            ],
            [
                'title' => 'Выбор зимних шин',
                'author' => 'Антон Соколов',
                'status' => 'Опубликовано',
                'tone' => 'success',
                'time' => '12:15',
                'datetime' => '2026-12-20T12:15:00+03:00',
                'image' => 'post-3.jpg',
            ],
            [
                'title' => 'Первый сезон на MX-5',
                'author' => 'Иван Крылов',
                'status' => 'Запланировано',
                'tone' => 'scheduled',
                'time' => '11:06',
                'datetime' => '2026-12-20T11:06:00+03:00',
                'image' => 'post-4.jpg',
            ],
        ];

        $recentComments = [
            [
                'name' => 'Павел Морозов',
                'avatar' => 'avatar-morozov.jpg',
                'time' => '14:40',
                'datetime' => '2026-12-20T14:40:00+03:00',
                'text' => 'Какой расход по трассе?',
            ],
            [
                'name' => 'Мария Белова',
                'avatar' => 'avatar-belova.jpg',
                'time' => '14:26',
                'datetime' => '2026-12-20T14:26:00+03:00',
                'text' => 'Спасибо за маршрут!',
            ],
            [
                'name' => 'Денис Котов',
                'avatar' => 'avatar-kotov.jpg',
                'time' => '13:54',
                'datetime' => '2026-12-20T13:54:00+03:00',
                'text' => 'На какой резине ездите?',
            ],
        ];

        return view('admin.overview.index', compact(
            'seo',
            'user',
            'posts',
            'commentsVerified',
            'commentsNotVerified',
            'commentsAll',
            'activeItem',
            'analytics',
            'attendance',
            'kpi',
            'moderation',
            'recentPosts',
            'recentComments',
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
