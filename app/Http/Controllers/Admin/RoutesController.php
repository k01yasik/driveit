<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Post;
use App\PostRoute;
use App\Services\AuthorPostService;
use App\Services\ModerationLogService;
use App\Services\PostModerationService;
use App\Services\PostService;
use App\Services\CategoryService;
use App\Support\AdminQuery;
use App\Support\PostStatus;
use App\Support\PostType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoutesController extends Controller
{
    private const PER_PAGE = 8;

    private const MONTHS = [
        1 => 'янв', 2 => 'фев', 3 => 'мар', 4 => 'апр', 5 => 'мая', 6 => 'июн',
        7 => 'июл', 8 => 'авг', 9 => 'сен', 10 => 'окт', 11 => 'ноя', 12 => 'дек',
    ];

    private const SORTS = ['updated_desc', 'updated_asc'];

    private const DISTANCES = [
        '0-200' => 'До 200 км',
        '200-800' => '200–800 км',
        '800+' => 'Больше 800 км',
    ];

    public function __construct(
        private readonly ModerationLogService $logs,
        private readonly AuthorPostService $authorPosts,
        private readonly PostService $postService,
        private readonly PostModerationService $moderationService,
        private readonly CategoryService $categories,
    ) {
    }

    public function index(Request $request): View
    {
        $status = PostStatus::normalize($request->query('status'));
        $moderationFilter = in_array($request->query('moderation'), ['pending', 'rejected', 'revision'], true)
            ? (string) $request->query('moderation')
            : '';
        $page = max(1, (int) $request->query('page', 1));
        $filters = AdminQuery::only($request, ['q', 'sort', 'region', 'road_type', 'distance']);
        $q = $filters['q'] ?? '';
        $region = $filters['region'] ?? '';
        $roadType = array_key_exists($filters['road_type'] ?? '', PostRoute::ROAD_TYPES) ? $filters['road_type'] : '';
        $distance = array_key_exists($filters['distance'] ?? '', self::DISTANCES) ? $filters['distance'] : '';
        $sort = in_array($filters['sort'] ?? '', self::SORTS, true) ? $filters['sort'] : 'updated_desc';

        $base = $this->routesQuery();
        if ($q !== '') {
            $base->where(function (Builder $where) use ($q): void {
                $where->where('name', 'like', '%' . $q . '%')
                    ->orWhere('title', 'like', '%' . $q . '%')
                    ->orWhereHas('routeData', function (Builder $route) use ($q): void {
                        $route->where('start_location', 'like', '%' . $q . '%')
                            ->orWhere('end_location', 'like', '%' . $q . '%')
                            ->orWhere('region', 'like', '%' . $q . '%');
                    });
            });
        }
        if ($region !== '') {
            $base->whereHas('routeData', fn (Builder $route) => $route->where('region', $region));
        }
        if ($roadType !== '') {
            $base->whereHas('routeData', fn (Builder $route) => $route->where('road_type', $roadType));
        }
        if ($distance !== '') {
            $base->whereHas('routeData', function (Builder $route) use ($distance): void {
                if ($distance === '0-200') {
                    $route->where('distance_km', '<', 200);
                } elseif ($distance === '200-800') {
                    $route->whereBetween('distance_km', [200, 800]);
                } else {
                    $route->where('distance_km', '>', 800);
                }
            });
        }

        $query = (clone $base)->with(['user.profile', 'routeData']);
        PostStatus::apply($query, $status);
        if ($moderationFilter !== '') {
            $query->where('moderation_status', $moderationFilter);
        }
        $query->orderBy('updated_at', $sort === 'updated_asc' ? 'asc' : 'desc')->orderBy('id', $sort === 'updated_asc' ? 'asc' : 'desc');

        $routes = $query->paginate(self::PER_PAGE, page: $page);
        if ($routes->total() > 0 && $routes->currentPage() > $routes->lastPage()) {
            abort(404);
        }

        $routes->setCollection($routes->getCollection()->map(fn (Post $post): array => $this->present($post)));

        $counts = PostStatus::counts($base);
        $draftCount = $counts['draft'] + $counts['scheduled'];
        $pendingCount = (clone $base)->where('moderation_status', Post::MODERATION_PENDING)->count();

        $tabs = [
            ['label' => 'Все', 'count' => $counts['all'], 'href' => route('admin.routes'), 'active' => $status === '' && $moderationFilter === ''],
            ['label' => 'Опубликовано', 'count' => $counts['published'], 'href' => route('admin.routes', ['status' => 'published']), 'active' => $status === 'published'],
            ['label' => 'На проверке', 'count' => $pendingCount, 'href' => route('admin.routes', ['moderation' => 'pending']), 'active' => $moderationFilter === 'pending'],
            ['label' => 'Черновики', 'count' => $draftCount, 'href' => route('admin.routes', ['status' => 'draft']), 'active' => $status === 'draft'],
            ['label' => 'В архиве', 'count' => $counts['archive'], 'href' => route('admin.routes', ['status' => 'archive']), 'active' => $status === 'archive'],
        ];

        $params = array_filter([
            'q' => $q,
            'status' => $status,
            'moderation' => $moderationFilter,
            'region' => $region,
            'road_type' => $roadType,
            'distance' => $distance,
            'sort' => $filters['sort'] ?? '',
        ], static fn ($value): bool => $value !== '' && $value !== null);

        $pageUrlPattern = AdminQuery::pagePattern(route('admin.routes'), $params);
        $firstPageUrl = AdminQuery::url(route('admin.routes'), $params);
        $sortUrls = [
            'updated' => AdminQuery::sortUrl(route('admin.routes'), $params, $sort === 'updated_asc' ? 'updated_desc' : 'updated_asc'),
        ];
        $hasFilters = $q !== '' || $region !== '' || $roadType !== '' || $distance !== '';
        $resetUrl = route('admin.routes', array_filter([
            'status' => $status,
            'moderation' => $moderationFilter,
        ]));
        $regionOptions = PostRoute::query()->whereNotNull('region')->where('region', '!=', '')->distinct()->orderBy('region')->pluck('region')->all();
        $roadTypeOptions = PostRoute::ROAD_TYPES;
        $distanceOptions = self::DISTANCES;

        return view('admin.routes.index', compact(
            'routes',
            'tabs',
            'status',
            'moderationFilter',
            'q',
            'region',
            'roadType',
            'distance',
            'sort',
            'regionOptions',
            'roadTypeOptions',
            'distanceOptions',
            'pageUrlPattern',
            'firstPageUrl',
            'sortUrls',
            'hasFilters',
            'resetUrl',
        ));
    }

    public function create(): View
    {
        return view('admin.routes.create', [
            'routeCategoryId' => PostType::categoryIds('routes')[0] ?? null,
            'roadTypeOptions' => PostRoute::ROAD_TYPES,
        ]);
    }

    public function store(\App\Http\Requests\AuthorPostRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['publication'] = $data['publication'] ?? 'keep';
        /** @var \App\User $admin */
        $admin = Auth::user();
        $post = $this->authorPosts->save($admin, null, $data);

        $this->logs->log('route.created', $post, $admin);

        return redirect()->route('admin.routes.edit', ['id' => $post->id])
            ->with('admin_status', 'Маршрут создан.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'min:1'],
            'action' => ['required', 'string', 'in:publish,unpublish,archive,restore,submit'],
        ]);

        $posts = $this->routesQuery()->whereIn('id', $data['ids'])->get();
        $updated = 0;

        foreach ($posts as $post) {
            match ($data['action']) {
                'publish' => $post->archived_at === null ? tap($post, function (Post $model): void {
                    if ($model->moderation_status !== Post::MODERATION_APPROVED) {
                        $model->moderation_status = Post::MODERATION_APPROVED;
                        $model->moderated_by = Auth::id();
                        $model->moderated_at = now();
                        $model->save();
                    }
                    $this->postService->publish($model->id);
                }) : null,
                'unpublish' => $this->postService->unpublish($post->id),
                'archive' => $this->postService->archive($post->id),
                'restore' => $this->postService->restore($post->id),
                'submit' => $this->moderationService->handleAction($post, 'submit', Auth::user()),
            };
            $updated++;
        }

        return back()->with('admin_status', 'Обновлено маршрутов: ' . $updated);
    }

    public function edit(int $id): View
    {
        $post = $this->routesQuery()->with(['user.profile', 'routeData', 'categories'])->findOrFail($id);
        $route = $post->routeData;
        [$moderationLabel, $moderationTone] = Post::moderationMeta($post->moderation_status);
        $statusKey = PostStatus::key($post);
        [$statusLabel, $statusTone] = PostStatus::meta($statusKey);
        $publicUrl = $post->isPublished() ? route('posts.show', ['slug' => $post->slug]) : null;

        return view('admin.routes.edit', [
            'post' => $post,
            'route' => $route,
            'roadTypeOptions' => PostRoute::ROAD_TYPES,
            'statusLabel' => $statusLabel,
            'statusTone' => $statusTone,
            'moderationLabel' => $moderationLabel,
            'moderationTone' => $moderationTone,
            'publicUrl' => $publicUrl,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $post = $this->routesQuery()->findOrFail($id);

        $data = $request->validate([
            'start_location' => ['nullable', 'string', 'max:255'],
            'end_location' => ['nullable', 'string', 'max:255'],
            'distance_km' => ['nullable', 'integer', 'min:0', 'max:20000'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:20000'],
            'region' => ['nullable', 'string', 'max:100'],
            'road_type' => ['nullable', Rule::in(array_keys(PostRoute::ROAD_TYPES))],
            'coordinates' => ['nullable', 'string', 'max:2000'],
        ]);

        PostRoute::query()->updateOrCreate(['post_id' => $post->id], [
            'start_location' => $this->nullable($data['start_location'] ?? null),
            'end_location' => $this->nullable($data['end_location'] ?? null),
            'distance_km' => isset($data['distance_km']) && $data['distance_km'] !== '' ? (int) $data['distance_km'] : null,
            'duration_minutes' => isset($data['duration_minutes']) && $data['duration_minutes'] !== '' ? (int) $data['duration_minutes'] : null,
            'region' => $this->nullable($data['region'] ?? null),
            'road_type' => $this->nullable($data['road_type'] ?? null),
            'coordinates' => $this->nullable($data['coordinates'] ?? null),
        ]);

        /** @var \App\User $admin */
        $admin = Auth::user();
        $this->logs->log('route.updated', $post, $admin);

        return redirect()->route('admin.routes.edit', ['id' => $post->id])
            ->with('admin_status', 'Характеристики маршрута сохранены.');
    }

    private function routesQuery(): Builder
    {
        $categoryIds = PostType::categoryIds('routes');

        return Post::query()->whereHas('categories', fn (Builder $query) => $query->whereIn('categories.id', $categoryIds));
    }

    private function nullable(?string $value): ?string
    {
        $value = $value !== null ? trim($value) : null;

        return $value === '' ? null : $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Post $post): array
    {
        $profile = $post->user?->profile;
        $author = trim(((string) ($profile?->first_name ?? '')) . ' ' . ((string) ($profile?->last_name ?? '')));
        if ($author === '') {
            $author = $post->user?->username ?? '—';
        }

        $statusKey = PostStatus::key($post);
        [$statusLabel, $statusTone] = PostStatus::meta($statusKey);
        [$moderationLabel, $moderationTone] = Post::moderationMeta($post->moderation_status);

        $route = $post->routeData;

        return [
            'id' => $post->id,
            'name' => (string) ($post->name ?: $post->title),
            'cities' => $route?->cities() ?? '—',
            'region' => $route?->region ?: '—',
            'road_type' => $route?->roadTypeLabel() ?? '—',
            'author' => $author,
            'avatar' => $profile?->avatar ? asset($profile->avatar) : null,
            'length' => $route?->lengthLabel() ?? '—',
            'duration' => $route?->durationLabel() ?? '—',
            'updated' => $this->formatDate(Carbon::parse($post->getRawOriginal('updated_at') ?? $post->updated_at ?? now())),
            'status' => $statusLabel,
            'tone' => $statusTone,
            'moderation_status' => $post->moderation_status,
            'moderation_label' => $moderationLabel,
            'moderation_tone' => $moderationTone,
            'image' => $post->image_path ? asset($post->image_path) : asset(Post::PLACEHOLDER_IMAGE),
            'coordinates' => $route?->coordinates,
        ];
    }

    private function formatDate(Carbon $date): string
    {
        return sprintf('%d %s %d', $date->day, self::MONTHS[$date->month] ?? '', $date->year);
    }
}
