<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Comment;
use App\Http\Controllers\Controller;
use App\Post;
use App\Report;
use App\Services\CommentService;
use App\Services\GoogleAnalyticsService;
use App\Services\PostDashboardService;
use App\Services\SeoService;
use App\Services\UserService;
use App\Support\AnalyticsPeriod;
use App\Support\AttendanceChart;
use App\Support\PostStatus;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class OverviewController extends Controller
{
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

        $period = AnalyticsPeriod::resolve($request->query('period'), null, $request->query('from'), $request->query('to'));
        $analytics = $googleAnalyticsService->getDashboardData($period['start'], $period['end']);
        $attendance = AttendanceChart::build($analytics);

        $gaCurrent = $analytics['current'] ?? null;
        $gaPrevious = $analytics['previous'] ?? null;

        $newUsers = User::query()->whereBetween('created_at', [$period['start'], $period['end']])->count();
        $previousNewUsers = User::query()->whereBetween('created_at', [$period['previousStart'], $period['previousEnd']])->count();
        $publishedPosts = Post::query()
            ->published()
            ->whereBetween('date_published', [$period['start'], $period['end']])
            ->count();
        $previousPosts = Post::query()
            ->published()
            ->whereBetween('date_published', [$period['previousStart'], $period['previousEnd']])
            ->count();
        $periodComments = Comment::query()->whereBetween('created_at', [$period['start'], $period['end']])->count();
        $previousComments = Comment::query()->whereBetween('created_at', [$period['previousStart'], $period['previousEnd']])->count();

        $kpi = [
            $this->kpiItem('Посетители', $gaCurrent['users'] ?? null, $gaPrevious['users'] ?? null, 'users', 'purple'),
            $this->kpiItem('Новые участники', $newUsers, $previousNewUsers, 'user-plus', 'green'),
            $this->kpiItem('Публикации', $publishedPosts, $previousPosts, 'file-text', 'orange'),
            $this->kpiItem('Комментарии', $periodComments, $previousComments, 'message-square', 'blue'),
        ];

        // Публикации и жалобы на модерации появятся вместе со статусами модерации
        // (этап 3), поэтому сейчас честные нули вместо фиксированных чисел макета.
        $moderation = [
            'comments' => Comment::query()
                ->where('status', Comment::STATUS_PENDING)
                ->where('is_verified', false)
                ->count(),
            'posts' => Post::query()->where('moderation_status', Post::MODERATION_PENDING)->count(),
            'reports' => Report::query()->where('status', Report::STATUS_NEW)->count(),
        ];
        $moderation['total'] = array_sum($moderation);

        $recentPosts = $this->recentPosts();
        $recentComments = $this->recentComments();
        $periods = AnalyticsPeriod::options();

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
            'period',
            'periods',
        ));
    }

    /**
     * @return array{label:string,value:string,delta:string,icon:string,tone:string}
     */
    private function kpiItem(string $label, int|float|null $current, int|float|null $previous, string $icon, string $tone): array
    {
        return [
            'label' => $label,
            'value' => AnalyticsPeriod::number($current),
            'delta' => AnalyticsPeriod::delta($current, $previous),
            'icon' => $icon,
            'tone' => $tone,
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    private function recentPosts(): array
    {
        return Post::query()
            ->with(['user.profile'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get()
            ->map(function (Post $post): array {
                $statusKey = PostStatus::key($post);
                [$statusLabel, $statusTone] = PostStatus::meta($statusKey);
                $created = $post->getRawOriginal('created_at');

                $profile = $post->user?->profile;
                $author = trim(((string) ($profile?->first_name ?? '')) . ' ' . ((string) ($profile?->last_name ?? '')));
                if ($author === '') {
                    $author = $post->user?->username ?? '—';
                }

                return [
                    'id' => $post->id,
                    'title' => (string) ($post->name ?: $post->title),
                    'author' => $author,
                    'status' => $statusLabel,
                    'tone' => $statusTone,
                    'time' => $created ? Carbon::parse($created)->format('H:i') : '',
                    'datetime' => $created ? Carbon::parse($created)->toIso8601String() : '',
                    'image' => $post->image_path ? asset($post->image_path) : asset(Post::PLACEHOLDER_IMAGE),
                    'url' => route('admin.posts.show', ['id' => $post->id]),
                ];
            })
            ->all();
    }

    /**
     * @return list<array<string, ?string>>
     */
    private function recentComments(): array
    {
        return Comment::query()
            ->with(['user.profile'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get()
            ->map(function (Comment $comment): array {
                $profile = $comment->user?->profile;
                $name = trim(((string) ($profile?->first_name ?? '')) . ' ' . ((string) ($profile?->last_name ?? '')));
                if ($name === '') {
                    $name = $comment->user?->username ?? 'Без имени';
                }
                $avatar = $profile?->avatar ? asset($profile->avatar) : null;
                $created = $comment->getRawOriginal('created_at');

                return [
                    'name' => $name,
                    'avatar' => $avatar,
                    'time' => $created ? Carbon::parse($created)->format('H:i') : '',
                    'datetime' => $created ? Carbon::parse($created)->toIso8601String() : '',
                    'text' => Str::limit(trim(html_entity_decode(strip_tags((string) $comment->message), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 120),
                    'url' => route('admin.comment.edit', ['comment' => $comment->id]),
                ];
            })
            ->all();
    }
}
