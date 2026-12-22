<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Post;
use App\Services\PaginatorService;
use App\Services\SeoService;
use App\Services\UserService;
use App\Support\PostStatus;
use App\Support\PostType;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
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
        private PaginatorService $paginatorService,
    ) {}

    public function index(Request $request, int $id = 1)
    {
        $status = PostStatus::normalize($request->query('status'));

        $query = Post::query()
            ->with(['user.profile', 'categories', 'car'])
            ->withCount(['comments as verified_comments_count' => fn ($comments) => $comments->verified()]);
        PostStatus::apply($query, $status);
        $posts = $query->orderByDesc('id')->paginate(config('pagination.postsPerPage'), page: max(1, $id));
        $this->paginatorService->ensurePageExists($posts);

        $posts = $this->enrichPosts($posts);
        $tabs = $this->buildTabs($status);
        $pageUrlPattern = str_replace(
            '__PAGE__',
            '{page}',
            route('admin.posts.paginate', ['id' => '__PAGE__'])
        );
        if ($status !== '') {
            $pageUrlPattern .= '?status=' . $status;
        }
        $firstPageUrl = route('admin.posts', $status !== '' ? ['status' => $status] : []);

        $title = "Все статьи. Страница - {$id}.";
        $seo = $request->routeIs('admin.posts')
            ? $this->seoService->getSeoData($request)
            : ['title' => $title, 'description' => $title];
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $activeItem = 'admin.posts';

        return view('admin.posts.index', compact('seo', 'user', 'posts', 'activeItem', 'tabs', 'pageUrlPattern', 'firstPageUrl', 'status'));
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
                'date_label' => $this->formatDate($displayDate),
                'time_label' => $displayDate->format('H:i'),
            ]);
        });

        return $posts->setCollection($enriched);
    }

    /**
     * @return list<array{label:string,count:int,href?:string,active?:bool,disabled?:bool}>
     */
    private function buildTabs(string $activeStatus = ''): array
    {
        $counts = PostStatus::counts();

        return [
            ['label' => 'Все', 'count' => $counts['all'], 'href' => route('admin.posts'), 'active' => $activeStatus === ''],
            ['label' => 'Опубликовано', 'count' => $counts['published'], 'href' => route('admin.posts', ['status' => 'published']), 'active' => $activeStatus === 'published'],
            ['label' => 'На проверке', 'count' => 0, 'disabled' => true],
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
