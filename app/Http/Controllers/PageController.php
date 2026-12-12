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
use App\Services\SortService\PostOrder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class PageController extends Controller
{
    public function __construct(
        private SeoService $seoService,
        private CommentService $commentService,
        private PostService $postService,
        private PaginatorService $paginatorService,
        private SuggestsService $suggestsService,
        private CategoryService $categoryService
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
        $posts = $this->postService->paginatePublishedPosts($page);
        $this->paginatorService->ensurePageExists($posts);
        $posts->setCollection($posts->getCollection()->map(fn (array $post) => $this->decorateHomePost($post)));

        return view('page.home', [
            'seo' => $this->seoService->getSeoData($request),
            'posts' => $posts,
            'sections' => $this->topLevelSections(),
            'readingNow' => $this->readingNow(),
            'profileCard' => $this->profileCard(),
            'active' => 'home',
        ]);
    }

    /**
     * Готовит данные карточки: подпись типа записи и выбор варианта карточки.
     */
    private function decorateHomePost(array $post): array
    {
        $post['rd_type'] = $post['categories'][0]['displayname'] ?? null;
        $post['rd_variant'] = $this->isArticlePost($post) ? 'article' : 'journal';

        return $post;
    }

    /**
     * Отдельного типа контента в БД нет: «статьёй» считаем справочные разделы,
     * «бортжурналом» — рассказы автора о своём автомобиле.
     */
    private function isArticlePost(array $post): bool
    {
        $articleCategories = [
            'helpful', 'law', 'car-device', 'auto-tips-for-begining',
            'car-care', 'moto-care', 'auto-repairs', 'moto-repairs',
        ];

        return array_intersect(array_column($post['categories'] ?? [], 'name'), $articleCategories) !== [];
    }

    /**
     * Верхнеуровневые разделы для меню, таблеток и блока «Разделы».
     */
    private function topLevelSections()
    {
        return $this->categoryService->getCategoriesForPostForm()
            ->filter(fn ($category) => $category->parentId === null)
            ->values();
    }

    /**
     * «Читают сейчас» — самые читаемые опубликованные записи.
     */
    private function readingNow(): array
    {
        $posts = $this->postService->paginateRankedPosts(PostOrder::Views, 1)->items();

        return array_map(fn (array $post) => [
            'name' => $post['name'],
            'slug' => $post['slug'],
            'image_path' => $post['image_path'] ?? null,
            'category' => $post['categories'][0]['displayname'] ?? null,
        ], array_slice($posts, 0, 3));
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
            'avatar' => $user->profile?->avatar,
            'memberSince' => $user->created_at?->year,
            'posts' => $user->posts()->published()->count(),
            'comments' => $user->comments()->count(),
            'views' => (int) $user->posts()->sum('views'),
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

    public function show(string $slug): View
    {
        $post = $this->postService->getPostBySlugWithUserData($slug);
        $this->postService->incrementViews($post['id']);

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
