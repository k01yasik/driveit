<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuthorPostRequest;
use App\Post;
use App\Services\AuthorPostService;
use App\Services\CategoryService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthorPostController extends Controller
{
    public function __construct(
        private readonly AuthorPostService $posts,
        private readonly CategoryService $categories,
        private readonly SettingsService $settings,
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

    public function create(Request $request): View
    {
        $this->ensureCanPublish($request);

        return $this->editor();
    }

    public function store(AuthorPostRequest $request): RedirectResponse
    {
        $this->ensureCanPublish($request);
        $post = $this->posts->save($request->user(), null, $request->validated());

        return $this->saved($request, $post);
    }

    public function edit(Request $request, string $username, Post $post): View
    {
        $this->ensureCanEdit($request);

        return $this->editor($post);
    }

    public function update(AuthorPostRequest $request, string $username, Post $post): RedirectResponse
    {
        $this->ensureCanEdit($request);
        $saved = $this->posts->save($request->user(), $post, $request->validated());

        return $this->saved($request, $saved);
    }

    public function unpublish(Request $request, string $username, Post $post): RedirectResponse
    {
        if (! $this->settings->get('publications.unpublish_own', true) && ! $request->user()->hasRole('admin')) {
            abort(403, 'Снятие публикаций отключено в настройках.');
        }

        $this->posts->unpublish($request->user(), $post);

        return redirect()->route('user.posts.edit', [$username, $post])
            ->with('status', 'Пост снят с публикации.');
    }

    private function editor(?Post $post = null): View
    {
        $body = old('body', $post?->body);

        return view('user.posts.editor', [
            'post' => $post,
            'route' => $post?->routeData,
            'body' => $this->posts->sanitize(is_string($body) ? $body : ''),
            'categories' => $this->categories->getCategoriesForPostForm(),
            'selectedCategoryId' => $post === null ? null
                : $this->categories->getSelectedCategoryId($post->categories),
            'defaultPublication' => (string) $this->settings->get('publications.default_state', 'now'),
            'scheduledAllowed' => (bool) $this->settings->get('publications.scheduled', true),
            'seo' => $this->seo($post === null ? 'Новый пост' : 'Редактирование поста'),
        ]);
    }

    private function ensureCanPublish(Request $request): void
    {
        $publisher = (string) $this->settings->get('publications.publisher', 'verified');
        if ($publisher === 'admins' && ! $request->user()->hasRole('admin')) {
            abort(403, 'Публикация записей ограничена администраторами.');
        }
    }

    private function ensureCanEdit(Request $request): void
    {
        if (! $this->settings->get('publications.edit_own', true) && ! $request->user()->hasRole('admin')) {
            abort(403, 'Редактирование записей отключено в настройках.');
        }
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
