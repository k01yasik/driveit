<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuthorPostRequest;
use App\Post;
use App\Services\AuthorPostService;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthorPostController extends Controller
{
    public function __construct(
        private readonly AuthorPostService $posts,
        private readonly CategoryService $categories,
    ) {
    }

    public function index(Request $request): View
    {
        return view('user.posts.index', [
            'posts' => $request->user()->posts()->latest('id')
                ->paginate(config('pagination.postsPerPage'))->withQueryString(),
            'seo' => $this->seo('Мои посты'),
        ]);
    }

    public function create(): View
    {
        return $this->editor();
    }

    public function store(AuthorPostRequest $request): RedirectResponse
    {
        $post = $this->posts->save($request->user(), null, $request->validated());

        return $this->saved($request, $post);
    }

    public function edit(string $username, Post $post): View
    {
        return $this->editor($post);
    }

    public function update(AuthorPostRequest $request, string $username, Post $post): RedirectResponse
    {
        $saved = $this->posts->save($request->user(), $post, $request->validated());

        return $this->saved($request, $saved);
    }

    public function unpublish(Request $request, string $username, Post $post): RedirectResponse
    {
        $this->posts->unpublish($request->user(), $post);

        return redirect()->route('user.posts.edit', [$username, $post])
            ->with('status', 'Пост снят с публикации.');
    }

    private function editor(?Post $post = null): View
    {
        $body = old('body', $post?->body);

        return view('user.posts.editor', [
            'post' => $post,
            'body' => $this->posts->sanitize(is_string($body) ? $body : ''),
            'categories' => $this->categories->getCategoriesForPostForm(),
            'selectedCategoryId' => $post === null ? null
                : $this->categories->getSelectedCategoryId($post->categories),
            'seo' => $this->seo($post === null ? 'Новый пост' : 'Редактирование поста'),
        ]);
    }

    private function saved(Request $request, Post $post): RedirectResponse
    {
        $status = match ($request->validated('publication')) {
            'schedule' => 'Публикация запланирована.',
            'now' => 'Пост опубликован.',
            default => 'Пост сохранён.',
        };

        return redirect()->route('user.posts.edit', [$request->user()->username, $post])
            ->with('status', $status);
    }

    private function seo(string $title): array
    {
        return ['title' => $title.' · DriveIt', 'description' => $title];
    }
}
