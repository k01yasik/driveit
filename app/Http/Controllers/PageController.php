<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\{
    CategoryService,
    PostService,
    RatingService,
    SeoService,
    CommentService,
    SuggestsService,
    PaginatorService
};
use App\Services\PostViewCounter;
use App\Services\SortService\PostOrder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class PageController extends Controller
{
    public function __construct(
        private SeoService $seoService,
        private CommentService $commentService,
        private PostService $postService,
        private PaginatorService $paginatorService,
        private SuggestsService $suggestsService,
        private CategoryService $categoryService,
        private PostViewCounter $postViewCounter
    ) {}

    public function home(Request $request): View
    {
        return $this->renderHome($request, 1);
    }

    public function homePaginate(int $id, Request $request): View
    {
        return $this->renderHome($request, $id);
    }

    /**
     * Главная: последние записи с пагинацией + сайдбар (профиль, разделы, «Читают сейчас»).
     */
    private function renderHome(Request $request, int $page): View
    {
        $categories = $this->categoryService->getCategoriesForPostForm();
        $categoryMap = $this->categoryMap($categories);

        $posts = $this->postService->paginatePublishedPosts($page);
        $this->paginatorService->ensurePageExists($posts);
        $posts->setCollection(
            $posts->getCollection()->map(fn (array $post) => $this->decorateHomePost($post, $categoryMap))
        );

        return view('page.home', [
            'seo' => $this->seoService->getSeoData($request),
            'posts' => $posts,
            'sections' => $categories->filter(fn ($category) => $category->parentId === null)->values(),
            'sidebarSections' => $this->sidebarSections($categories),
            'readingNow' => $this->readingNow($categoryMap),
            'profileCard' => $this->profileCard(),
            'publicationCounts' => $this->publicationCounts(),
            'active' => 'home',
        ]);
    }

    /**
     * Счётчики панели «Мои публикации»: опубликованные, черновики, запланированные.
     * Архивные записи в панели не показываются и не считаются.
     *
     * @return array{published: int, drafts: int, scheduled: int}|null
     */
    private function publicationCounts(): ?array
    {
        $user = Auth::user();

        if ($user === null) {
            return null;
        }

        return [
            'published' => $user->posts()->published()->count(),
            'drafts' => $user->posts()->where('is_published', false)->whereNull('archived_at')->count(),
            'scheduled' => $user->posts()->where('is_published', true)->whereNull('archived_at')
                ->where('date_published', '>', now())->count(),
        ];
    }

    /**
     * Строки блока «Разделы» в правой колонке.
     * По макету их четыре: два типа записей и два уточняющих раздела.
     */
    private function sidebarSections($categories): array
    {
        $wanted = ['journal', 'auto-repairs', 'routes', 'auto-reviews'];
        $byName = [];

        foreach ($categories as $category) {
            $byName[$category->name] = $category;
        }

        $rows = [];

        foreach ($wanted as $name) {
            if (isset($byName[$name])) {
                $rows[] = ['name' => $name, 'label' => match ($name) {
                    'auto-repairs' => 'Ремонт и обслуживание',
                    'auto-reviews' => 'Выбор автомобиля',
                    default => $byName[$name]->displayName,
                }];
            }
        }

        return $rows;
    }

    /**
     * Плоская карта категорий: id => [parent_id, name, displayname].
     * Нужна, чтобы по категориям записи найти её верхнеуровневый тип
     * (Бортжурналы / Маршруты / Статьи) без лишних запросов.
     */
    private function categoryMap($categories): array
    {
        $map = [];

        foreach ($categories as $category) {
            $map[$category->id] = [
                'parent_id' => $category->parentId,
                'name' => $category->name,
                'displayname' => $category->displayName,
            ];
        }

        return $map;
    }

    /**
     * Верхнеуровневый тип записи: поднимаемся по цепочке parent_id до корня.
     */
    private function topLevelType(array $categoryNames, array $categoryMap): ?array
    {
        $attached = [];

        foreach ($categoryMap as $category) {
            if (in_array($category['name'], $categoryNames, true)) {
                $attached[] = $category;
            }
        }

        if ($attached === []) {
            return null;
        }

        // тип записи — присоединённая категория верхнего уровня (Бортжурналы/Маршруты/Статьи)
        foreach ($attached as $category) {
            if ($category['parent_id'] === null) {
                return $category;
            }
        }

        // иначе (например, запись только в старой категории) поднимаемся до корня
        $cursor = $attached[0];

        for ($depth = 0; $cursor['parent_id'] !== null && $depth < 5; $depth++) {
            if (!isset($categoryMap[$cursor['parent_id']])) {
                break;
            }

            $cursor = $categoryMap[$cursor['parent_id']];
        }

        return $cursor;
    }

    /**
     * Готовит данные карточки: тип записи, уточняющая категория и вариант карточки.
     * «Статьи» рисуются как статьи, «Бортжурналы» и «Маршруты» — как бортжурналы.
     */
    private function decorateHomePost(array $post, array $categoryMap): array
    {
        $names = array_column($post['categories'] ?? [], 'name');
        $type = $this->topLevelType($names, $categoryMap);

        $post['rd_type'] = $type['displayname'] ?? ($post['categories'][0]['displayname'] ?? null);
        $post['rd_type_slug'] = $type['name'] ?? null;
        $post['rd_variant'] = ($type['name'] ?? null) === 'articles' ? 'article' : 'journal';
        $post['rd_category'] = $this->specificCategory($post['categories'] ?? [], $type);

        // данные карточки по макету: имя автора, абсолютная дата, счётчики
        $author = $this->authorName($post);
        $post['rd_author'] = $author;
        $post['rd_author_initials'] = $this->initials($author);
        $post['rd_date'] = $this->absoluteDate($post['published_raw'] ?? null);
        $post['rd_likes'] = (int) ($post['rating_count'] ?? 0);
        $post['rd_comments'] = (int) ($post['comments_count'] ?? 0);
        $post['rd_reading'] = (int) ($post['reading_time'] ?? 0);

        // в карточках макет подписывает тип в единственном числе: «Бортжурнал», «Статья»
        $post['rd_type_label'] = match ($type['name'] ?? null) {
            'journal' => 'Бортжурнал',
            'articles' => 'Статья',
            'routes' => 'Маршрут',
            default => $type['displayname'] ?? null,
        };

        // вторая часть подписи: марка машины у бортжурнала («Бортжурнал · BMW»),
        // иначе уточняющий раздел
        $post['rd_type_note'] = $post['car']['make'] ?? $post['rd_category'];

        return $post;
    }

    /**
     * Имя автора для карточки: подпись из профиля, иначе логин.
     */
    private function authorName(array $post): ?string
    {
        $profile = $post['user']['profile'] ?? [];
        $name = trim(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? ''));

        if ($name !== '') {
            return $name;
        }

        return $post['user']['username'] ?? null;
    }

    /**
     * Инициалы для аватара-заглушки: «Михаил Орлов» → «МО».
     */
    private function initials(?string $name): string
    {
        if ($name === null || $name === '') {
            return '';
        }

        $words = preg_split('/\s+/u', trim($name)) ?: [];
        $letters = '';

        foreach ($words as $word) {
            $letters .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return mb_substr($letters !== '' ? $letters : mb_strtoupper($name), 0, 2);
    }

    /**
     * Абсолютная дата публикации по-русски: «28 ноября 2026».
     */
    private function absoluteDate(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->locale('ru')->translatedFormat('j F Y');
    }

    /**
     * Уточняющая (дочерняя) категория записи — для подписи «Бортжурнал • Ремонт автомобиля».
     */
    private function specificCategory(array $categories, ?array $type): ?string
    {
        foreach ($categories as $category) {
            if ($type === null || $category['name'] !== $type['name']) {
                return $category['displayname'];
            }
        }

        return null;
    }

    /**
     * «Читают сейчас» — самые читаемые опубликованные записи.
     */
    private function readingNow(array $categoryMap): array
    {
        $posts = $this->postService->paginateRankedPosts(PostOrder::Views, 1)->items();

        return array_map(function (array $post) use ($categoryMap): array {
            $categories = $post['categories'] ?? [];
            $type = $this->topLevelType(array_column($categories, 'name'), $categoryMap);

            return [
                'name' => $post['name'],
                'slug' => $post['slug'],
                'image_path' => $post['image_path'] ?? null,
                'category' => $this->specificCategory($categories, $type) ?? ($type['displayname'] ?? null),
            ];
        }, array_slice($posts, 0, 3));
    }

    /**
     * Данные карточки профиля в сайдбаре (только для авторизованных).
     */
    private function profileCard(): ?array
    {
        $user = Auth::user();

        if ($user === null) {
            return null;
        }

        return [
            'username' => $user->username,
            'name' => trim(($user->profile?->first_name ?? '') . ' ' . ($user->profile?->last_name ?? '')) ?: $user->username,
            'avatar' => $user->profile?->avatar,
            'memberSince' => $user->created_at?->year,
            'posts' => $user->posts()->published()->count(),
            'comments' => $user->comments()->count(),
            'views' => (int) $user->posts()->published()->sum('views'),
        ];
    }

    public function index(Request $request): View
    {
        return $this->paginate(1, $request);
    }

    public function paginate(int $id, Request $request): View
    {
        $posts = $this->postService->paginatePublishedPosts($id);
        $this->paginatorService->ensurePageExists($posts);

        return view('posts.index', [
            'seo' => $this->seoService->getSeoData($request),
            'posts' => $posts,
        ]);
    }

    public function bestRated(Request $request): View
    {
        return $this->ranked($request, PostOrder::Rating);
    }

    public function bestRatedByPeriod(string $period, RatingService $ratingService): View
    {
        $week = $period === 'week';
        $title = $week ? __('Top posts of the week') : __('Top posts of the month');
        $posts = $ratingService->topPosts($week ? 7 : 30, config('pagination.postsPerPage'));
        $this->paginatorService->ensurePageExists($posts);
        $this->postService->withPaginatedPostStats($posts);

        return view('posts.list', [
            'seo' => ['title' => $title, 'description' => $title],
            'breadcrumb' => $title,
            'posts' => $posts,
            'ratingPeriod' => $period,
        ]);
    }

    public function bestComments(Request $request): View
    {
        return $this->ranked($request, PostOrder::Comments);
    }

    public function bestCommentsByMonth(Request $request): View
    {
        $title = __('Best of the month by comments');
        try {
            $seo = $this->seoService->getSeoData($request);
        } catch (ModelNotFoundException) {
            $seo = ['title' => $title, 'description' => $title];
        }

        return view('posts.best-comments', [
            'seo' => $seo,
            'posts' => $this->postService->calculatePostStats($this->postService->getPostsByMonth()),
            'breadcrumb' => $title,
        ]);
    }

    public function bestViews(Request $request): View
    {
        return $this->ranked($request, PostOrder::Views);
    }

    public function commentsPaginate(int $id, Request $request): View
    {
        return $this->ranked($request, PostOrder::Comments, $id);
    }

    public function ratedPaginate(int $id, Request $request): View
    {
        return $this->ranked($request, PostOrder::Rating, $id);
    }

    public function viewsPaginate(int $id, Request $request): View
    {
        return $this->ranked($request, PostOrder::Views, $id);
    }

    public function about(Request $request): View
    {
        return view('page.about', [
            'seo' => $this->seoService->getSeoData($request)
        ]);
    }

    public function rules(Request $request): View
    {
        return view('page.rules', [
            'seo' => $this->seoService->getSeoData($request)
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $post = $this->postService->getPostBySlugWithUserData($slug);
        $this->postViewCounter->record($request, $post);

        return view('posts.show', [
            'seo' => $this->getPostSeoData($post),
            'post' => $post,
            'sortedComments' => $this->commentService->getNestedComments($post['id']),
            'authenticated' => Auth::check(),
            'suggestPosts' => $this->suggestsService->forPost($post['id'])
        ]);
    }

    public function notFound(): Response
    {
        return response()->view('errors.404', [], 404);
    }

    private function getPostSeoData(array $post): array
    {
        return [
            "title" => $post['title'],
            "description" => $post['description'],
            "image" => $post['image_path'],
            "type" => "article"
        ];
    }

    private function ranked(Request $request, PostOrder $order, int $page = 1): View
    {
        [$breadcrumb, $route, $pageRoute] = match ($order) {
            PostOrder::Rating => [__('Best posts by rating'), 'posts.rated', 'best.rated.paginate'],
            PostOrder::Comments => [__('Best posts by comments'), 'posts.comments', 'best.comments.paginate'],
            PostOrder::Views => [__('Best posts by views'), 'posts.views', 'best.views.paginate'],
        };

        $posts = $this->postService->paginateRankedPosts($order, $page);
        $this->paginatorService->ensurePageExists($posts);

        return view('posts.list', [
            'seo' => $this->seoService->getSeoData($request),
            'breadcrumb' => $breadcrumb,
            'rankingRoute' => $route,
            'rankingPageRoute' => $pageRoute,
            'posts' => $posts,
        ]);
    }
}
