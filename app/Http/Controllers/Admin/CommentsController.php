<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Comment;
use App\Http\Controllers\Controller;
use App\Post;
use App\Services\CommentModerationService;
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

    private const BULK_ACTIONS = [
        'publish' => Comment::STATUS_PUBLISHED,
        'unpublish' => Comment::STATUS_HIDDEN,
        'hide' => Comment::STATUS_HIDDEN,
        'spam' => Comment::STATUS_SPAM,
        'pending' => Comment::STATUS_PENDING,
    ];

    public function __construct(
        private SeoService $seoService,
        private UserService $userService,
        private CommentService $commentService,
        private PaginatorService $paginatorService,
    ) {}

    public function index(Request $request, int $id = 1)
    {
        return $this->renderList($request, null, max(1, $id), 'admin.comments');
    }

    public function published(Request $request)
    {
        return $this->renderList($request, Comment::STATUS_PUBLISHED, max(1, (int) $request->query('page', 1)), 'admin.comments.published');
    }

    public function unpublished(Request $request)
    {
        return $this->renderList($request, Comment::STATUS_PENDING, max(1, (int) $request->query('page', 1)), 'admin.comments.unpublished');
    }

    public function hidden(Request $request)
    {
        return $this->renderList($request, Comment::STATUS_HIDDEN, max(1, (int) $request->query('page', 1)), 'admin.comments.hidden');
    }

    public function spam(Request $request)
    {
        return $this->renderList($request, Comment::STATUS_SPAM, max(1, (int) $request->query('page', 1)), 'admin.comments.spam');
    }

    /**
     * Смена статуса одного комментария (скрыть, спам, вернуть на проверку, опубликовать).
     */
    public function status(Request $request, int $comment, CommentModerationService $moderation)
    {
        $data = $request->validate([
            'status' => ['required', 'string', 'in:pending,published,hidden,spam'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $model = Comment::query()->findOrFail($comment);
        $moderation->setStatus($model, $data['status'], Auth::user(), $data['reason'] ?? null);

        return back()->with('admin_status', 'Статус комментария обновлён.');
    }

    /**
     * Массовые действия над выбранными комментариями.
     */
    public function bulk(Request $request, CommentModerationService $moderation)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'min:1'],
            'action' => ['required', 'string', 'in:' . implode(',', array_keys(self::BULK_ACTIONS))],
        ]);

        $status = self::BULK_ACTIONS[$data['action']];
        $updated = 0;
        $comments = Comment::query()->whereIn('id', $data['ids'])->get();

        foreach ($comments as $comment) {
            if ($moderation->setStatus($comment, $status, Auth::user())) {
                $updated++;
            }
        }

        return back()->with('admin_status', 'Обновлено комментариев: ' . $updated);
    }

    private function renderList(Request $request, ?string $status, int $page, string $filterAction)
    {
        $filters = AdminQuery::only($request, ['q', 'post', 'period', 'sort']);
        $q = $filters['q'] ?? '';
        $postId = max(0, (int) ($filters['post'] ?? 0));
        $period = AdminQuery::normalizePeriod($filters['period'] ?? '');
        $sort = in_array($filters['sort'] ?? '', self::SORTS, true) ? $filters['sort'] : 'date_desc';

        $query = Comment::query()->with(['user.profile', 'post']);
        $this->applyStatusFilter($query, $status);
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
        $counts = $this->statusCounts();
        $unpublish_comments_count = $counts[Comment::STATUS_PENDING];
        $commentsVerified = $counts[Comment::STATUS_PUBLISHED];
        $activeItem = 'admin.comments';

        $tabs = $this->tabs($status, $counts);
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
        $unpublished = $status === Comment::STATUS_PENDING;
        $published = $status === Comment::STATUS_PUBLISHED;
        $currentStatus = $status;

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
            'unpublished',
            'published',
            'currentStatus',
        ));
    }

    private function applyStatusFilter(Builder $query, ?string $status): void
    {
        match ($status) {
            Comment::STATUS_PUBLISHED => $query->where('is_verified', true),
            Comment::STATUS_PENDING => $query->where('is_verified', false)->where('status', Comment::STATUS_PENDING),
            Comment::STATUS_HIDDEN => $query->where('status', Comment::STATUS_HIDDEN),
            Comment::STATUS_SPAM => $query->where('status', Comment::STATUS_SPAM),
            default => null,
        };
    }

    /**
     * @return array{all:int,published:int,pending:int,hidden:int,spam:int}
     */
    private function statusCounts(): array
    {
        return [
            'all' => Comment::query()->count(),
            Comment::STATUS_PUBLISHED => Comment::query()->where('is_verified', true)->count(),
            Comment::STATUS_PENDING => Comment::query()->where('is_verified', false)->where('status', Comment::STATUS_PENDING)->count(),
            Comment::STATUS_HIDDEN => Comment::query()->where('status', Comment::STATUS_HIDDEN)->count(),
            Comment::STATUS_SPAM => Comment::query()->where('status', Comment::STATUS_SPAM)->count(),
        ];
    }

    /**
     * @param array{all:int,published:int,pending:int,hidden:int,spam:int} $counts
     */
    private function tabs(?string $active, array $counts): array
    {
        return [
            ['label' => 'Все', 'count' => $counts['all'], 'href' => route('admin.comments'), 'active' => $active === null],
            ['label' => 'Опубликовано', 'count' => $counts[Comment::STATUS_PUBLISHED], 'href' => route('admin.comments.published'), 'active' => $active === Comment::STATUS_PUBLISHED],
            ['label' => 'На проверке', 'count' => $counts[Comment::STATUS_PENDING], 'href' => route('admin.comments.unpublished'), 'active' => $active === Comment::STATUS_PENDING],
            ['label' => 'Скрытые', 'count' => $counts[Comment::STATUS_HIDDEN], 'href' => route('admin.comments.hidden'), 'active' => $active === Comment::STATUS_HIDDEN],
            ['label' => 'Спам', 'count' => $counts[Comment::STATUS_SPAM], 'href' => route('admin.comments.spam'), 'active' => $active === Comment::STATUS_SPAM],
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
