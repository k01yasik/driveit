<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PaginatorService;
use App\Services\PostService;
use App\Services\SeoService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PostsController extends Controller
{
    public function __construct(
        private SeoService $seoService,
        private UserService $userService,
        private PostService $postService,
        private PaginatorService $paginatorService,
    ) {}

    public function index(Request $request, int $id = 1)
    {
        $posts = $this->postService->getPaginatedPostsOrderedById($id);
        $this->paginatorService->ensurePageExists($posts);

        $title = "Все статьи. Страница - {$id}.";
        $seo = $request->routeIs('admin.posts')
            ? $this->seoService->getSeoData($request)
            : ['title' => $title, 'description' => $title];
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $activeItem = 'admin.posts';

        return view('admin.posts.index', compact('seo', 'user', 'posts', 'activeItem'));
    }
}
