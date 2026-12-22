<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Comment;
use App\Http\Controllers\Controller;
use App\Post;
use App\Services\AdminCommentService;
use App\Services\CommentService;
use App\Services\PaginatorService;
use App\Services\SeoService;
use App\Services\UserService;
use App\Support\AdminQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CommentsController extends Controller
{
    private const SORTS = ['date_desc', 'date_asc'];

    public function __construct(
        private SeoService $seoService,
        private UserService $userService,
        private CommentService $commentService,
        private PaginatorService $paginatorService,
    ) {}

    public function index(Request $request, int $id = 1)
    {
        return $this->renderList($request, null, max(1, $id), 'admin.comments', false, false);
    }

    public function published(Request $request)
    {
        $page = max(1, (int) $request->query('page', 1));

        return $this->renderList($request, true, $page, 'admin.comments.published', true, false);
    }

    public function unpublished(Request $request)
    {
        $page = max(1, (int) $request->query('page', 1));

        return $this->renderList($request, false, $page, 'admin.comments.unpublished', false, true);
    }

    /**
     * Массовое одобрение и снятие с публикации выбранных комментариев.
     */
    public function bulk(Request $request, AdminCommentService $adminCommentService)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'min:1'],
            'action' => ['required', 'string', 'in:publish,unpublish'],
        ]);

        $updated = 0;
        $comments = Comment::query()->whereIn('id', $data['ids'])->get();

        foreach ($comments as $comment) {
            $isVerified = (bool) $comment->is_verified;

            if ($data['action'] === 'publish' && ! $isVerified) {
                $adminCommentService->publish($comment->id);
                $updated++;
            } elseif ($data['action'] === 'unpublish' && $isVerified) {
                $adminCommentService->publish($comment->id);
                $updated++;
            }
        }

        return back()->with('admin_status', 'Обновлено комментариев: ' . $updated);
    }

    private function renderList(Request $request, ?bool $verified, int $page, string $filterAction, bool $published, bool $unpublished)
    {
        $filters = AdminQuery::only($request, ['q', 'post', 'period', 'sort']);
        $q = $filters['q'] ?? '';
        $postId = max(0, (int) ($filters['post'] ?? 0));
        $period = AdminQuery::normalizePeriod($filters['period'] ?? '');
        $sort = in_array($filters['sort'] ?? '', self::SORTS, true) ? $filters['sort'] : 'date_desc';

        $query = Comment::query()->with(['user.profile', 'post']);
        if ($verified !== null) {
            $query->where('is_verified', $verified);
        }
        if ($q !== '') {
            $query->where(function (Builder $where) use ($q): void {
                $where->where('message', 'like', '%' . $q . '%')
                    ->orWhereHas('user', function (Builder $users) use ($q): void {
                        $users->where('username', 'like', '%' . $q . '%')
                            ->orWhereHas('profile', function (Builder $profile) use ($q): void {
                                $profile->where('first_name', 'like', '%' . $q . '%')
                                    ->orWhere('last_name', 'like', '%' . $q . '%');
                            });
                    });
            });
        }
        if ($postId > 0) {
            $query->where('post_id', $postId);
        }
        AdminQuery::applyPeriod($query, 'created_at', $period);
        $query->orderBy('created_at', $sort === 'date_asc' ? 'asc' : 'desc')
            ->orderBy('id', $sort === 'date_asc' ? 'asc' : 'desc');

        $comments = $query->paginate(config('pagination.comments_per_page'), page: $page);
        $this->paginatorService->ensurePageExists($comments);

        $title = "Все комментарии. Страница - {$page}.";
        $seo = $request->routeIs('admin.comments')
            ? $this->seoService->getSeoData($request)
            : ['title' => $title, 'description' => $title];
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $unpublish_comments_count = $this->commentService->getCommentsNotVerifiedCount();
        $commentsVerified = $this->commentService->getCommentsVerifiedCount();
        $activeItem = 'admin.comments';

        $tabs = $this->tabs($unpublished, $commentsVerified + $unpublish_comments_count, $commentsVerified, $unpublish_comments_count, $published);
        $postTypes = $this->postTypes($comments->getCollection()->pluck('post_id')->all());

        $params = array_filter([
            'q' => $q,
            'post' => $postId > 0 ? $postId : '',
            'period' => $period,
            'sort' => $filters['sort'] ?? '',
        ], static fn ($value): bool => $value !== '' && $value !== null);

        if ($filterAction === 'admin.comments') {
            $paginatePattern = str_replace(
                '__PAGE__',
                '{page}',
                AdminQuery::url(route('admin.comments.paginate', ['id' => '__PAGE__']), $params)
            );
            $firstPageUrl = AdminQuery::url(route('admin.comments'), $params);
        } else {
            $paginatePattern = AdminQuery::pagePattern(route($filterAction), $params);
            $firstPageUrl = AdminQuery::url(route($filterAction), $params);
        }

        $postOptions = Post::query()
            ->whereHas('comments')
            ->orderByDesc('id')
            ->limit(200)
            ->get(['id', 'title', 'name'])
            ->mapWithKeys(fn (Post $post): array => [$post->id => $post->name ?: $post->title])
            ->all();

        $sortUrls = [
            'date' => AdminQuery::sortUrl(route($filterAction), $params, $sort === 'date_asc' ? 'date_desc' : 'date_asc'),
        ];
        $periodOptions = AdminQuery::periodOptions();
        $hasFilters = $q !== '' || $postId > 0 || $period !== '';
        $resetUrl = route($filterAction);
        $paginator = $comments;

        $view = $unpublished ? 'admin.comments.unpublished' : 'admin.comments.index';

        return view($view, compact(
            'seo',
            'comments',
            'user',
            'unpublish_comments_count',
            'commentsVerified',
            'activeItem',
            'tabs',
            'postTypes',
            'paginator',
            'paginatePattern',
            'firstPageUrl',
            'filterAction',
            'q',
            'postId',
            'period',
            'sort',
            'sortUrls',
            'postOptions',
            'periodOptions',
            'resetUrl',
            'hasFilters',
        ) + [
            'published' => $published,
            'unpublished' => $unpublished,
        ]);
    }

    /**
     * Вкладки экрана комментариев. «Скрытые» и «Спам» пока без бэкенда —
     * показываем честный ноль и отключаем переход.
     */
    private function tabs(bool $unpublished, int $total, int $verified, int $unverified, bool $published = false): array
    {
        return [
            [
                'label' => 'Все',
                'count' => $total,
                'href' => route('admin.comments'),
                'active' => ! $unpublished && ! $published,
            ],
            [
                'label' => 'Опубликовано',
                'count' => $verified,
                'href' => route('admin.comments.published'),
                'active' => $published,
            ],
            [
                'label' => 'На проверке',
                'count' => $unverified,
                'href' => route('admin.comments.unpublished'),
                'active' => $unpublished,
            ],
            [
                'label' => 'Скрытые',
                'count' => 0,
                'disabled' => true,
            ],
            [
                'label' => 'Спам',
                'count' => 0,
                'disabled' => true,
            ],
        ];
    }

    /**
     * Тип публикации по корневой категории поста: Бортжурнал / Маршрут / Статья.
     *
     * @param  array<int, int|string>  $postIds
     * @return array<int, string>
     */
    private function postTypes(array $postIds): array
    {
        $postIds = array_values(array_unique(array_filter(array_map('intval', $postIds))));
        if ($postIds === []) {
            return [];
        }

        $rows = DB::table('category_post')
            ->join('categories', 'categories.id', '=', 'category_post.category_id')
            ->whereIn('category_post.post_id', $postIds)
            ->get(['category_post.post_id', 'categories.name']);

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row->post_id][] = (string) $row->name;
        }

        $types = [];
        foreach ($grouped as $postId => $names) {
            if (in_array('journal', $names, true)) {
                $types[$postId] = 'Бортжурнал';
            } elseif (in_array('routes', $names, true)) {
                $types[$postId] = 'Маршрут';
            } else {
                $types[$postId] = 'Статья';
            }
        }

        return $types;
    }
}
