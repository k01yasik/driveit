<?php

namespace App\Http\Controllers;

use App\Services\CommentService;
use App\Services\GoogleAnalyticsService;
use App\Services\PaginatorService;
use App\Services\PostDashboardService;
use App\Services\PostService;
use App\Services\UserService;
use Illuminate\Http\Request;
use App\Services\SeoService;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    public function __construct(private SeoService $seoService,
                                private UserService $userService,
                                private PostDashboardService $postDashboardService,
                                private CommentService $commentService,
                                private PostService $postService,
                                private PaginatorService $paginatorService)
    {}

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

        return view('admin.index', compact('seo', 'user', 'posts', 'commentsVerified',
            'commentsNotVerified', 'commentsAll', 'activeItem', 'analytics'));
    }

    public function users(Request $request)
    {
        $seo = $this->seoService->getSeoData($request);

        $user = $this->userService->getCurrentUserWithProfile(Auth::id());

        $users = $this->userService->getAllUsers();

        $activeItem = $this->seoService->getRouteName($request);

        return view('admin.users', compact('seo', 'user', 'users', 'activeItem'));
    }

    public function verified(Request $request)
    {
        $seo = $this->seoService->getSeoData($request);

        $user = $this->userService->getCurrentUserWithProfile(Auth::id());

        $users = $this->userService->getVerifiedUsers();

        $activeItem = $this->seoService->getRouteName($request);

        return view('admin.users', compact('seo', 'user', 'users', 'activeItem'));
    }

    public function unverified(Request $request)
    {
        $seo = $this->seoService->getSeoData($request);

        $user = $this->userService->getCurrentUserWithProfile(Auth::id());

        $users = $this->userService->getUnverifiedUsers();

        $activeItem = $this->seoService->getRouteName($request);

        return view('admin.users', compact('seo', 'user', 'users', 'activeItem'));
    }

    public function banned(Request $request)
    {
        $seo = $this->seoService->getSeoData($request);

        $user = $this->userService->getCurrentUserWithProfile(Auth::id());

        $users = $this->userService->getBannedUsers();

        $activeItem = $this->seoService->getRouteName($request);

        return view('admin.users', compact('seo', 'user', 'users', 'activeItem'));
    }

    public function show(Request $request, $username)
    {
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());

        $data = $this->userService->getUserByUsername($username);

        $seo = [
            'title' => 'Информация о пользователе '.$data['username'],
            'description' => 'Информация о пользователе '.$data['username']
        ];

        return view('admin.user.show', compact('seo', 'user', 'data'));
    }

    public function delete(Request $request, $username)
    {
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());

        $data = $this->userService->getUserByUsername($username);

        $seo = [
            'title' => 'Удаление пользователя '.$data['username'],
            'description' => 'Удаление пользователя '.$data['username']
        ];

        return view('admin.user.delete', compact('seo', 'user', 'data'));
    }

    public function posts(Request $request, int $id = 1)
    {
        $posts = $this->postService->getPaginatedPostsOrderedById($id);
        $this->paginatorService->ensurePageExists($posts);

        $title = "Все статьи. Страница - {$id}.";
        $seo = $request->routeIs('admin.posts')
            ? $this->seoService->getSeoData($request)
            : ['title' => $title, 'description' => $title];
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $activeItem = 'admin.posts';

        return view('admin.posts', compact('seo', 'user', 'posts', 'activeItem'));
    }

    public function comments(Request $request, int $id = 1)
    {
        $comments = $this->commentService->getPaginatedComments($id);
        $this->paginatorService->ensurePageExists($comments);

        $title = "Все комментарии. Страница - {$id}.";
        $seo = $request->routeIs('admin.comments')
            ? $this->seoService->getSeoData($request)
            : ['title' => $title, 'description' => $title];
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $unpublish_comments_count = $this->commentService->getCommentsNotVerifiedCount();
        $activeItem = 'admin.comments';

        return view('admin.comments', compact('seo', 'comments', 'user', 'unpublish_comments_count', 'activeItem'));
    }

    public function unpublished(Request $request)
    {
        $seo = $this->seoService->getSeoData($request);

        $comments = $this->commentService->getUnpublishedComments();

        $unpublish_comments_count = $this->commentService->getCommentsNotVerifiedCount();

        $user = $this->userService->getCurrentUserWithProfile(Auth::id());

        return view('admin.unpublished', compact('seo', 'comments', 'user', 'unpublish_comments_count'));
    }
}
