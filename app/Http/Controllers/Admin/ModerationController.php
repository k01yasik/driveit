<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Car;
use App\Comment;
use App\Http\Controllers\Controller;
use App\Post;
use App\Report;
use App\Services\SeoService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ModerationController extends Controller
{
    public function __construct(
        private SeoService $seoService,
        private UserService $userService,
    ) {}

    public function index(Request $request): View
    {
        $seo = ['title' => 'Модерация', 'description' => 'Очереди проверки контента'];  // no seo row needed for this internal page
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $activeItem = 'admin.moderation';

        $counts = [
            'posts' => Post::query()->where('moderation_status', Post::MODERATION_PENDING)->count(),
            'comments' => Comment::query()
                ->where('status', Comment::STATUS_PENDING)
                ->where('is_verified', false)
                ->count(),
            'journals' => Car::query()->where('journal_status', Car::JOURNAL_PENDING)->count(),
            'reports' => Report::query()->where('status', Report::STATUS_NEW)->count(),
        ];

        $sections = [
            [
                'key' => 'posts',
                'label' => 'Публикации',
                'count' => $counts['posts'],
                'href' => route('admin.posts', ['moderation' => 'pending']),
                'description' => 'Записи, ожидающие проверки публикации.',
            ],
            [
                'key' => 'comments',
                'label' => 'Комментарии',
                'count' => $counts['comments'],
                'href' => route('admin.comments.unpublished'),
                'description' => 'Неподтверждённые комментарии участников.',
            ],
            [
                'key' => 'journals',
                'label' => 'Бортжурналы',
                'count' => $counts['journals'],
                'href' => route('admin.journals', ['status' => Car::JOURNAL_PENDING]),
                'description' => 'Бортжурналы, ожидающие проверки.',
            ],
            [
                'key' => 'reports',
                'label' => 'Жалобы',
                'count' => $counts['reports'],
                'href' => route('admin.reports', ['status' => Report::STATUS_NEW]),
                'description' => 'Новые жалобы, требующие рассмотрения.',
            ],
        ];

        return view('admin.moderation.index', compact('seo', 'user', 'activeItem', 'counts', 'sections'));
    }
}
