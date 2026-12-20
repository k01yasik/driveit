<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Category;
use App\Http\Controllers\Controller;
use App\Post;
use App\Services\PaginatorService;
use App\Services\PostService;
use App\Services\SeoService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class PostsController extends Controller
{
    private const MONTHS = [
        1 => 'янв',
        2 => 'фев',
        3 => 'мар',
        4 => 'апр',
        5 => 'мая',
        6 => 'июн',
        7 => 'июл',
        8 => 'авг',
        9 => 'сен',
        10 => 'окт',
        11 => 'ноя',
        12 => 'дек',
    ];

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

        $posts = $this->enrichPosts($posts);
        $tabs = $this->buildTabs();
        $pageUrlPattern = str_replace(
            '__PAGE__',
            '{page}',
            route('admin.posts.paginate', ['id' => '__PAGE__'])
        );

        $title = "Все статьи. Страница - {$id}.";
        $seo = $request->routeIs('admin.posts')
            ? $this->seoService->getSeoData($request)
            : ['title' => $title, 'description' => $title];
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $activeItem = 'admin.posts';

        return view('admin.posts.index', compact('seo', 'user', 'posts', 'activeItem', 'tabs', 'pageUrlPattern'));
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

        $categoryMap = Category::query()->get(['id', 'name', 'parent_id'])->keyBy('id');
        $now = now();
        $position = 0;

        $enriched = collect($items)->map(function ($item) use ($models, $categoryMap, $now, &$position): array {
            $position++;
            $id = (int) (is_array($item) ? ($item['id'] ?? 0) : $item->id);
            $model = $models->get($id);

            if (! $model instanceof Post) {
                return is_array($item) ? $item : $item->toArray();
            }

            $rawPublished = $model->getRawOriginal('date_published');
            $publishedAt = $rawPublished !== null ? Carbon::parse($rawPublished) : null;
            $archivedAt = $model->getRawOriginal('archived_at');

            $statusKey = match (true) {
                $archivedAt !== null => 'archive',
                $publishedAt !== null && $publishedAt->gt($now) => 'scheduled',
                (bool) $model->is_published => 'published',
                default => 'draft',
            };

            [$statusLabel, $statusTone] = match ($statusKey) {
                'archive' => ['В архиве', 'archive'],
                'scheduled' => ['Запланировано', 'scheduled'],
                'published' => ['Опубликовано', 'success'],
                default => ['Черновик', 'neutral'],
            };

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
                'image_path' => $model->image_path ?: '/images/admin/post-' . (($position - 1) % 8 + 1) . '.jpg',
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
                'type_label' => $this->resolveType($model, $categoryMap),
                'status_key' => $statusKey,
                'status_label' => $statusLabel,
                'status_tone' => $statusTone,
                'date_label' => $this->formatDate($displayDate),
                'time_label' => $displayDate->format('H:i'),
            ]);
        });

        return $posts->setCollection($enriched);
    }

    private function resolveType(Post $post, Collection $categoryMap): string
    {
        if ($post->car_id !== null) {
            return 'Бортжурнал';
        }

        foreach ($post->categories as $category) {
            $root = $categoryMap->get($category->id);
            $guard = 0;

            while ($root && $root->parent_id !== null && $guard++ < 10) {
                $parent = $categoryMap->get($root->parent_id);
                if (! $parent instanceof Category) {
                    break;
                }
                $root = $parent;
            }

            $label = match ($root?->name) {
                'journal' => 'Бортжурнал',
                'routes' => 'Маршрут',
                'articles' => 'Статья',
                default => null,
            };

            if ($label !== null) {
                return $label;
            }
        }

        return 'Статья';
    }

    /**
     * @return list<array{label:string,count:int,href?:string,active?:bool,disabled?:bool}>
     */
    private function buildTabs(): array
    {
        $now = now();

        $all = Post::query()->count();
        $archive = Post::query()->whereNotNull('archived_at')->count();
        $scheduled = Post::query()
            ->whereNull('archived_at')
            ->whereNotNull('date_published')
            ->where('date_published', '>', $now)
            ->count();
        $published = Post::query()
            ->whereNull('archived_at')
            ->where('is_published', true)
            ->where(function ($query) use ($now): void {
                $query->whereNull('date_published')->orWhere('date_published', '<=', $now);
            })
            ->count();
        $draft = Post::query()
            ->whereNull('archived_at')
            ->where('is_published', false)
            ->where(function ($query) use ($now): void {
                $query->whereNull('date_published')->orWhere('date_published', '<=', $now);
            })
            ->count();

        return [
            ['label' => 'Все', 'count' => $all, 'href' => route('admin.posts'), 'active' => true],
            ['label' => 'Опубликовано', 'count' => $published, 'disabled' => true],
            ['label' => 'На проверке', 'count' => 0, 'disabled' => true],
            ['label' => 'Черновики', 'count' => $draft, 'disabled' => true],
            ['label' => 'Запланировано', 'count' => $scheduled, 'disabled' => true],
            ['label' => 'Архив', 'count' => $archive, 'disabled' => true],
        ];
    }

    private function formatDate(Carbon $date): string
    {
        return sprintf('%d %s %d', $date->day, self::MONTHS[$date->month] ?? '', $date->year);
    }
}
