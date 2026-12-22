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
use App\Services\PostCardPresenter;
use App\Services\PostViewCounter;
use App\Services\SortService\PostOrder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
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
        private PostViewCounter $postViewCounter,
        private PostCardPresenter $cardPresenter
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
        $categoryMap = $this->cardPresenter->categoryMap($categories);

        $posts = $this->postService->paginatePublishedPosts($page);
        $this->paginatorService->ensurePageExists($posts);
        $posts->setCollection(
            $posts->getCollection()->map(fn (array $post) => $this->cardPresenter->present($post, $categoryMap))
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
     * «Читают сейчас» — самые читаемые опубликованные записи.
     */
    private function readingNow(array $categoryMap): array
    {
        $posts = $this->postService->paginateRankedPosts(PostOrder::Views, 1)->items();

        return array_map(function (array $post) use ($categoryMap): array {
            $categories = $post['categories'] ?? [];
            $type = $this->cardPresenter->topLevelType(array_column($categories, 'name'), $categoryMap);

            return [
                'name' => $post['name'],
                'slug' => $post['slug'],
                'image_path' => $post['image_path'] ?? null,
                'category' => $this->cardPresenter->specificCategory($categories, $type) ?? ($type['displayname'] ?? null),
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

        $categoryMap = $this->cardPresenter->categoryMap();
        $posts->setCollection(
            $posts->getCollection()->map(fn (array $post) => $this->cardPresenter->present($post, $categoryMap))
        );

        return view('posts.index', [
            'seo' => $this->seoService->forPagination($this->seoService->getSeoData($request), $id),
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
        $this->presentPaginatedPosts($posts);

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

        $posts = $this->postService->calculatePostStats($this->postService->getPostsByMonth());
        $categoryMap = $this->cardPresenter->categoryMap();
        $posts = array_map(
            fn (array $post) => $this->cardPresenter->present($post, $categoryMap),
            $posts
        );

        return view('posts.best-comments', [
            'seo' => $seo,
            'posts' => $posts,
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
        $post = $this->cardPresenter->present($post, $this->cardPresenter->categoryMap());

        return view('posts.show', [
            'seo' => array_merge($this->getPostSeoData($post), $this->seoService->forPost($post)),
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
        $this->presentPaginatedPosts($posts);

        return view('posts.list', [
            'seo' => $this->seoService->getSeoData($request),
            'breadcrumb' => $breadcrumb,
            'rankingRoute' => $route,
            'rankingPageRoute' => $pageRoute,
            'posts' => $posts,
        ]);
    }

    /**
     * Добавляет карточкам рейтингов rd-данные (вариант карточки, тип, автор, дата).
     */
    private function presentPaginatedPosts(LengthAwarePaginator $posts): void
    {
        $categoryMap = $this->cardPresenter->categoryMap();
        $posts->setCollection(
            $posts->getCollection()->map(fn (array $post) => $this->cardPresenter->present($post, $categoryMap))
        );
    }
}
