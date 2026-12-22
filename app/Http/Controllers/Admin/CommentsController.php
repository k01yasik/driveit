<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Comment;
use App\Http\Controllers\Controller;
use App\Services\CommentService;
use App\Services\PaginatorService;
use App\Services\SeoService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CommentsController extends Controller
{
    public function __construct(
        private SeoService $seoService,
        private UserService $userService,
        private CommentService $commentService,
        private PaginatorService $paginatorService,
    ) {}

    public function index(Request $request, int $id = 1)
    {
        $comments = $this->commentService->getPaginatedComments($id);
        $this->paginatorService->ensurePageExists($comments);

        $title = "Все комментарии. Страница - {$id}.";
        $seo = $request->routeIs('admin.comments')
            ? $this->seoService->getSeoData($request)
            : ['title' => $title, 'description' => $title];
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $unpublish_comments_count = $this->commentService->getCommentsNotVerifiedCount();
        $commentsVerified = $this->commentService->getCommentsVerifiedCount();
        $activeItem = 'admin.comments';

        $tabs = $this->tabs(false, $commentsVerified + $unpublish_comments_count, $commentsVerified, $unpublish_comments_count);
        $postTypes = $this->postTypes($comments->getCollection()->pluck('post_id')->all());
        $paginatePattern = str_replace('__PAGE__', '{page}', route('admin.comments.paginate', ['id' => '__PAGE__']));
        $firstPageUrl = route('admin.comments');

        return view('admin.comments.index', compact(
            'seo',
            'comments',
            'user',
            'unpublish_comments_count',
            'commentsVerified',
            'activeItem',
            'tabs',
            'postTypes',
            'paginatePattern',
            'firstPageUrl',
        ));
    }

    public function published(Request $request)
    {
        $page = max(1, (int) $request->query('page', 1));
        $comments = $this->commentService->getPaginatedComments($page, true);
        $this->paginatorService->ensurePageExists($comments);

        $seo = $this->seoService->getSeoData($request);
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $unpublish_comments_count = $this->commentService->getCommentsNotVerifiedCount();
        $commentsVerified = $this->commentService->getCommentsVerifiedCount();
        $activeItem = 'admin.comments';

        $tabs = $this->tabs(false, $commentsVerified + $unpublish_comments_count, $commentsVerified, $unpublish_comments_count, true);
        $postTypes = $this->postTypes($comments->getCollection()->pluck('post_id')->all());
        $paginatePattern = route('admin.comments.published') . '?page={page}';
        $firstPageUrl = route('admin.comments.published');

        return view('admin.comments.index', compact(
            'seo',
            'comments',
            'user',
            'unpublish_comments_count',
            'commentsVerified',
            'activeItem',
            'tabs',
            'postTypes',
            'paginatePattern',
            'firstPageUrl',
        ));
    }

    public function unpublished(Request $request)
    {
        $seo = $this->seoService->getSeoData($request);
        $comments = $this->commentService->getUnpublishedComments();
        $unpublish_comments_count = $this->commentService->getCommentsNotVerifiedCount();
        $commentsVerified = $this->commentService->getCommentsVerifiedCount();
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $activeItem = 'admin.comments';

        // toArray() применяет аксессор created_at (diffForHumans), поэтому
        // абсолютную дату для очереди на проверке берём из БД отдельно.
        $rawDates = DB::table('comments')
            ->whereIn('id', array_column($comments, 'id'))
            ->pluck('created_at', 'id')
            ->all();
        foreach ($comments as &$comment) {
            $comment['created_at_raw'] = $rawDates[$comment['id']] ?? null;
        }
        unset($comment);

        $tabs = $this->tabs(true, $commentsVerified + $unpublish_comments_count, $commentsVerified, $unpublish_comments_count);
        $postTypes = $this->postTypes(array_column($comments, 'post_id'));

        return view('admin.comments.unpublished', compact(
            'seo',
            'comments',
            'user',
            'unpublish_comments_count',
            'commentsVerified',
            'activeItem',
            'tabs',
            'postTypes',
        ));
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
                'active' => !$unpublished && !$published,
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
