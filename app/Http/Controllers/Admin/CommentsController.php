<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CommentService;
use App\Services\PaginatorService;
use App\Services\SeoService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommentsController extends Controller
{
    public function __construct(
        private SeoService $seoService,
        private UserService $userService,
        private CommentService $commentService,
        private PaginatorService $paginatorService,
    ) {}

    public function index(Request $request, int $id = 1)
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

        return view('admin.comments.index', compact('seo', 'comments', 'user', 'unpublish_comments_count', 'activeItem'));
    }

    public function unpublished(Request $request)
    {
        $seo = $this->seoService->getSeoData($request);
        $comments = $this->commentService->getUnpublishedComments();
        $unpublish_comments_count = $this->commentService->getCommentsNotVerifiedCount();
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $activeItem = 'admin.comments';

        return view('admin.comments.unpublished', compact('seo', 'comments', 'user', 'unpublish_comments_count', 'activeItem'));
    }
}
