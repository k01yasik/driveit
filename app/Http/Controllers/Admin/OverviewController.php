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
use Illuminate\Support\Facades\Auth;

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
        $analytics = $googleAnalyticsService->getDashboardData();

        return view('admin.overview.index', compact(
            'seo', 'user', 'posts', 'commentsVerified', 'commentsNotVerified', 'commentsAll', 'activeItem', 'analytics'
        ));
    }
}
