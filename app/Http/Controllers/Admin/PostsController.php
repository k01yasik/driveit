<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Post;
use App\Services\PaginatorService;
use App\Services\PostModerationService;
use App\Services\PostService;
use App\Services\SeoService;
use App\Services\UserService;
use App\Support\AdminQuery;
use App\Support\PostStatus;
use App\Support\PostType;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class PostsController extends Controller
{
    private const MONTHS = [
        1 => 'янв', 2 => 'фев', 3 => 'мар', 4 => 'апр', 5 => 'мая', 6 => 'июн',
        7 => 'июл', 8 => 'авг', 9 => 'сен', 10 => 'окт', 11 => 'ноя', 12 => 'дек',
    ];

    private const SORTS = ['date_desc', 'date_asc', 'views_desc', 'comments_desc'];

    public function __construct(
        private SeoService $seoService,
        private UserService $userService,
        private PaginatorService $paginatorService,
        private PostService $postService,
        private PostModerationService $postModerationService,
    ) {}

    public function index(Request $request, int $id = 1)
    {
        $status = PostStatus::normalize($request->query('status'));
        $moderationFilter = in_array($request->query('moderation'), ['pending', 'rejected', 'revision'], true)
            ? (string) $request->query('moderation')
            : '';
        $filters = AdminQuery::only($request, ['q', 'type', 'author', 'period', 'sort']);
        $q = $filters['q'] ?? '';
        $type = in_array($filters['type'] ?? '', array_keys(PostType::LABELS), true) ? $filters['type'] : '';
        $authorId = max(0, (int) ($filters['author'] ?? 0));
        $period = AdminQuery::normalizePeriod($filters['period'] ?? '');
        $sort = in_array($filters['sort'] ?? '', self::SORTS, true) ? $filters['sort'] : 'date_desc';

        $base = Post::query();
        if ($q !== '') {
            $base->where(function (Builder $where) use ($q): void {
                $where->where('name', 'like', '%' . $q . '%')->orWhere('title', 'like', '%' . $q . '%');
            });
        }
        if ($type !== '') {
            PostType::applyFilter($base, $type);
        }
        if ($authorId > 0) {
            $base->where('user_id', $authorId);
        }
        AdminQuery::applyPeriod($base, 'date_published', $period);

        $query = (clone $base)
            ->with(['user.profile', 'categories', 'car'])
            ->withCount(['comments as verified_comments_count' => fn ($comments) => $comments->verified()]);
        PostStatus::apply($query, $status);
        if ($moderationFilter !== '') {
            $query->where('moderation_status', $moderationFilter);
        }
        $this->applySort($query, $sort);
        $posts = $query->paginate(config('pagination.postsPerPage'), page: max(1, $id));
        $this->paginatorService->ensurePageExists($posts);

        $posts = $this->enrichPosts($posts);
        $tabs = $this->buildTabs($status, PostStatus::counts($base), $moderationFilter, (clone $base)->where('moderation_status', Post::MODERATION_PENDING)->count());

        $params = array_filter([
            'q' => $q,
            'type' => $type,
            'author' => $authorId > 0 ? $authorId : '',
            'period' => $period,
            'status' => $status,
            'moderation' => $moderationFilter,
            'sort' => $filters['sort'] ?? '',
        ], static fn ($value): bool => $value !== '' && $value !== null);

        $pageUrlPattern = str_replace(
            '__PAGE__',
            '{page}',
            AdminQuery::url(route('admin.posts.paginate', ['id' => '__PAGE__']), $params)
        );
        $firstPageUrl = AdminQuery::url(route('admin.posts'), $params);

        $authorOptions = User::query()
            ->whereHas('posts')
            ->with('profile')
            ->orderBy('username')
            ->get()
            ->mapWithKeys(fn (User $u): array => [$u->id => $u->displayName()])
            ->all();
        $typeOptions = PostType::LABELS;
        $periodOptions = AdminQuery::periodOptions();
        $sortUrls = [
            'date' => AdminQuery::sortUrl(route('admin.posts'), $params, $sort === 'date_asc' ? 'date_desc' : 'date_asc'),
            'views' => AdminQuery::sortUrl(route('admin.posts'), $params, 'views_desc'),
            'comments' => AdminQuery::sortUrl(route('admin.posts'), $params, 'comments_desc'),
        ];
        $resetUrl = route('admin.posts', $status !== '' ? ['status' => $status] : []);
        $hasFilters = $q !== '' || $type !== '' || $authorId > 0 || $period !== '';

        $title = "Все статьи. Страница - {$id}.";
        $seo = $request->routeIs('admin.posts')
            ? $this->seoService->getSeoData($request)
            : ['title' => $title, 'description' => $title];
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $activeItem = 'admin.posts';

        return view('admin.posts.index', compact(
            'seo',
            'user',
            'posts',
            'activeItem',
            'tabs',
            'pageUrlPattern',
            'firstPageUrl',
            'status',
            'moderationFilter',
            'q',
            'type',
            'authorId',
            'period',
            'sort',
            'typeOptions',
            'authorOptions',
            'periodOptions',
            'sortUrls',
            'resetUrl',
            'hasFilters',
        ));
    }

    /**
     * Массовые действия над выбранными публикациями.
     */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'min:1'],
            'action' => ['required', 'string', 'in:publish,unpublish,archive,restore'],
        ]);

        $updated = 0;
        $posts = Post::query()->whereIn('id', $data['ids'])->get();

        foreach ($posts as $post) {
            $action = $data['action'];
            $changed = match ($action) {
                'publish' => $post->archived_at === null && (! $post->is_published || $post->moderation_status !== Post::MODERATION_APPROVED),
                'unpublish' => (bool) $post->is_published,
                'archive' => $post->archived_at === null,
                'restore' => $post->archived_at !== null,
            };

            if (! $changed) {
                continue;
            }

            match ($action) {
                'publish' => $this->publishApproved($post),
                'unpublish' => $this->postService->unpublish($post->id),
                'archive' => $this->postService->archive($post->id),
                'restore' => $this->postService->restore($post->id),
            };
            $updated++;
        }

        return back()->with('admin_status', 'Обновлено публикаций: ' . $updated);
    }

    /**
     * Массовая публикация: снимает расхождение между is_published и модерацией —
     * опубликованная администратором запись должна быть видна на сайте.
     */
    private function publishApproved(Post $post): void
    {
        if ($post->moderation_status !== Post::MODERATION_APPROVED) {
            $post->moderation_status = Post::MODERATION_APPROVED;
            $post->moderated_by = Auth::id();
            $post->moderated_at = now();
            $post->save();
        }
        $this->postService->publish($post->id);
    }

    /**
     * Действие модерации над публикацией: отправить на проверку, одобрить,
     * отклонить или вернуть автору на доработку.
     */
    public function moderation(Request $request, int $id)
    {
        $post = Post::query()->findOrFail($id);

        $data = $request->validate([
            'action' => ['required', 'string', 'in:submit,approve,reject,revision'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var \App\User $moderator */
        $moderator = Auth::user();
        $this->postModerationService->handleAction($post, $data['action'], $moderator, $data['reason'] ?? null);

        $messages = [
            'submit' => 'Публикация отправлена на проверку.',
            'approve' => 'Публикация одобрена.',
            'reject' => 'Публикация отклонена.',
            'revision' => 'Публикация возвращена на доработку.',
        ];

        return back()->with('admin_status', $messages[$data['action']]);
    }

    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'date_asc' => $query->orderByRaw('COALESCE(date_published, created_at) ASC')->orderBy('id'),
            'views_desc' => $query->orderByDesc('views')->orderByDesc('id'),
            'comments_desc' => $query->orderByDesc('comments_total')->orderByDesc('id'),
            default => $query->orderByRaw('COALESCE(date_published, created_at) DESC')->orderByDesc('id'),
        };
    }

    /**
     * Дополняет строки пагинатора полями для списка админки: автор, тип записи,
     * статус, дата/время и счётчики. Сортировка и состав страницы не меняются.
     */
    private function enrichPosts(LengthAwarePaginator $posts): LengthAwarePaginator
    {
        $items = $posts->getCollection()->all();
        $ids = array_values(array_filter(array_map(
            static fn ($item): int => (int) (is_array($item) ? ($item['id'] ?? 0) : $item->id),
            $items
        )));

        $models = Post::query()
            ->whereIn('id', $ids)
            ->with(['user.profile', 'categories', 'car'])
            ->withCount(['comments as verified_comments_count' => fn ($comments) => $comments->verified()])
            ->get()
            ->keyBy('id');

        $categoryMap = \Illuminate\Support\Collection::make(PostType::categoryMap());
        $now = now();

        $enriched = collect($items)->map(function ($item) use ($models, $categoryMap, $now): array {
            $id = (int) (is_array($item) ? ($item['id'] ?? 0) : $item->id);
            $model = $models->get($id);

            if (! $model instanceof Post) {
                return is_array($item) ? $item : $item->toArray();
            }

            $rawPublished = $model->getRawOriginal('date_published');
            $publishedAt = $rawPublished !== null ? Carbon::parse($rawPublished) : null;
            $archivedAt = $model->getRawOriginal('archived_at');

            $statusKey = PostStatus::key($model, $now);
            [$statusLabel, $statusTone] = PostStatus::meta($statusKey);

            $displayDate = $publishedAt ?? $model->created_at ?? $now;
            $profile = $model->user?->profile;
            $authorName = trim(((string) ($profile?->first_name ?? '')) . ' ' . ((string) ($profile?->last_name ?? '')));
            if ($authorName === '') {
                $authorName = $model->user?->username ?? '—';
            }

            $comments = (int) ($model->comments_total ?? 0);
            if ($comments <= 0) {
                $comments = (int) ($model->verified_comments_count ?? 0);
            }

            $base = $model->toArray();

            return array_merge($base, [
                'id' => $model->id,
                'name' => $model->name ?: $model->title,
                'title' => $model->title,
                'image_path' => $model->image_path ?: Post::PLACEHOLDER_IMAGE,
                'is_published' => (bool) $model->is_published,
                'date_published' => $publishedAt?->toDateTimeString(),
                'archived_at' => $archivedAt,
                'views' => (int) ($model->views ?? 0),
                'comments_total' => $comments,
                'comments_count' => (int) ($model->verified_comments_count ?? 0),
                'user' => $model->user ? [
                    'id' => $model->user->id,
                    'username' => $model->user->username,
                    'profile' => $profile ? [
                        'first_name' => $profile->first_name,
                        'last_name' => $profile->last_name,
                        'avatar' => $profile->avatar,
                    ] : null,
                ] : null,
                'author_name' => $authorName,
                'type_label' => PostType::label($model, $categoryMap),
                'status_key' => $statusKey,
                'status_label' => $statusLabel,
                'status_tone' => $statusTone,
                'moderation_status' => $model->moderation_status,
                'moderation_label' => Post::moderationMeta($model->moderation_status)[0],
                'moderation_tone' => Post::moderationMeta($model->moderation_status)[1],
                'moderation_reason' => $model->moderation_reason,
                'date_label' => $this->formatDate($displayDate),
                'time_label' => $displayDate->format('H:i'),
            ]);
        });

        return $posts->setCollection($enriched);
    }

    /**
     * @param array{all:int,published:int,draft:int,scheduled:int,archive:int} $counts
     * @return list<array{label:string,count:int,href?:string,active?:bool,disabled?:bool}>
     */
    private function buildTabs(string $activeStatus = '', ?array $counts = null, string $moderationFilter = '', int $pendingModeration = 0): array
    {
        $counts ??= PostStatus::counts();

        return [
            ['label' => 'Все', 'count' => $counts['all'], 'href' => route('admin.posts'), 'active' => $activeStatus === '' && $moderationFilter === ''],
            ['label' => 'Опубликовано', 'count' => $counts['published'], 'href' => route('admin.posts', ['status' => 'published']), 'active' => $activeStatus === 'published'],
            ['label' => 'На проверке', 'count' => $pendingModeration, 'href' => route('admin.posts', ['moderation' => 'pending']), 'active' => $moderationFilter === 'pending'],
            ['label' => 'Отклонённые', 'count' => $counts['rejected'] ?? 0, 'href' => route('admin.posts', ['moderation' => 'rejected']), 'active' => $moderationFilter === 'rejected'],
            ['label' => 'На доработке', 'count' => $counts['revision'] ?? 0, 'href' => route('admin.posts', ['moderation' => 'revision']), 'active' => $moderationFilter === 'revision'],
            ['label' => 'Черновики', 'count' => $counts['draft'], 'href' => route('admin.posts', ['status' => 'draft']), 'active' => $activeStatus === 'draft'],
            ['label' => 'Запланировано', 'count' => $counts['scheduled'], 'href' => route('admin.posts', ['status' => 'scheduled']), 'active' => $activeStatus === 'scheduled'],
            ['label' => 'Архив', 'count' => $counts['archive'], 'href' => route('admin.posts', ['status' => 'archive']), 'active' => $activeStatus === 'archive'],
        ];
    }

    private function formatDate(Carbon $date): string
    {
        return sprintf('%d %s %d', $date->day, self::MONTHS[$date->month] ?? '', $date->year);
    }
}
