<?php

namespace App\Repositories;

use App\Services\SearchQueryExpander;
use App\Services\SortService\PostOrder;
use App\Category;
use App\Repositories\Interfaces\PostRepositoryInterface;
use App\Post;
use App\Entities\Post as PostEntity;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PostRepository implements PostRepositoryInterface
{
    public function __construct(private SearchQueryExpander $queryExpander) {}

    public function store(PostEntity $postEntity, int $userId, array $postCategoriesId): void
    {
        DB::transaction(function () use ($postEntity, $userId, $postCategoriesId): void {
            $post = new Post;
            $post->slug = $postEntity->getSlug();
            $post->title = $postEntity->getTitle();
            $post->description = $postEntity->getDescription();
            $post->name = $postEntity->getName();
            $post->caption = $postEntity->getCaption();
            $post->body = $postEntity->getBody();
            $post->image_path = $postEntity->getImagePath();
            $post->is_published = $postEntity->isPublished();
            $post->user_id = $userId;
            $post->views = $postEntity->getViews();
            $post->save();

            $post->categories()->attach(array_unique($postCategoriesId));
        });
    }

    public function update(PostEntity $postEntity, int $postId, array $postCategoriesId): void
    {
        DB::transaction(function () use ($postEntity, $postId, $postCategoriesId): void {
            $post = Post::lockForUpdate()->findOrFail($postId);
            $post->title = $postEntity->getTitle();
            $post->description = $postEntity->getDescription();
            $post->name = $postEntity->getName();
            $post->caption = $postEntity->getCaption();
            $post->body = $postEntity->getBody();
            $post->image_path = $postEntity->getImagePath();
            $post->save();

            $post->categories()->sync($postCategoriesId);
        });
    }

    public function getPostStatus(PostEntity $postEntity): bool
    {
        return (bool) Post::select('is_published')->findOrFail($postEntity->getId())->is_published;
    }

    public function setPublication(int $postId, bool $published): void
    {
        DB::transaction(function () use ($postId, $published): void {
            $post = Post::lockForUpdate()->findOrFail($postId);
            $post->changePublication($published);
            if ($post->isDirty()) {
                $post->save();
            }
        });
    }

    public function setArchived(int $postId, bool $archived): void
    {
        DB::transaction(function () use ($postId, $archived): void {
            $post = Post::lockForUpdate()->findOrFail($postId);

            if (($post->archived_at !== null) === $archived) {
                return;
            }

            $post->archived_at = $archived ? now() : null;
            $post->is_published = false;
            $post->date_published = null;
            $post->save();
        });
    }

    public function updateHtml(string $body, int $postId): void
    {
        $post = Post::findOrFail($postId);
        $post->body = clean($body);
        $post->save();
    }

    public function getPostByIdWithUserData(int $postId): array
    {
        $post = Post::with(['user.profile', 'categories'])->withCardStats()->findOrFail($postId);

        return $post->toArray() + ['publication_due' => $post->isPublished()];
    }

    public function getPostByIdWithCategories(int $postId): array
    {
        return Post::with('categories')->findOrFail($postId)->toArray();
    }

    public function getById(int $postId): array
    {
        return Post::findOrFail($postId)->toArray();
    }

    public function getPaginatedPostsOrderedById(int $pageId, int $numberPosts): LengthAwarePaginator
    {
        return Post::orderByDesc('id')->paginate($numberPosts, page: $pageId)
            ->through(fn (Post $post) => $post->toArray());
    }

    public function getPostBySlugWithUserData(string $slug): array
    {
        $post = Post::with(['user.profile', 'categories', 'car', 'routeData'])->withCardStats()
            // сырая дата публикации: аксессор date_published отдаёт «2 недели назад»,
            // а шапке записи нужна абсолютная дата («28 ноября 2026»)
            ->addSelect('posts.date_published as published_raw')
            ->published()->where('slug', $slug)->firstOrFail();
        $publishedAt = $post->getRawOriginal('date_published');

        return $post->toArray() + [
            'published_at_iso' => $publishedAt ? Carbon::parse($publishedAt)->toIso8601String() : null,
        ];
    }

    public function getPaginatedPostsByCategoryId(int $categoryId, int $pageId, int $numberPosts): LengthAwarePaginator
    {
        return Category::findOrFail($categoryId)
            ->posts()
            ->with(['user.profile', 'categories', 'car', 'routeData'])->withCardStats()
            // сырая дата публикации: аксессор date_published отдаёт «2 недели назад»,
            // а карточкам списков нужна абсолютная дата («28 ноября 2026»)
            ->addSelect('posts.date_published as published_raw')
            ->published()
            ->orderByDesc('posts.date_published')
            ->orderByDesc('posts.id')
            ->paginate($numberPosts, page: $pageId);
    }

    public function getAllPublishedPosts(): array
    {
        return Post::with(['user.profile', 'categories'])->withCardStats()->published()->orderByDesc('date_published')->get()->toArray();
    }

    public function getPostsByMonth(): array
    {
        $start = now()->startOfMonth();

        return $this->rankedPosts(PostOrder::Comments)
            ->where('date_published', '>=', $start)
            ->where('date_published', '<', $start->copy()->addMonth())
            ->get()
            ->toArray();
    }

    public function getRelatedPosts(int $postId, int $limit): array
    {
        $saved = DB::table('suggests')->where('post_id', $postId)
            ->selectRaw('suggest as post_id, id as first_link_id, NULL as shared_categories');

        $overlap = DB::table('category_post as source')
            ->join('category_post as candidate', 'candidate.category_id', '=', 'source.category_id')
            ->where('source.post_id', $postId)
            ->where('candidate.post_id', '<>', $postId)
            ->selectRaw('candidate.post_id, NULL as first_link_id, COUNT(*) as shared_categories')
            ->groupBy('candidate.post_id');

        $matches = DB::query()->fromSub($saved->unionAll($overlap), 'matches')
            ->selectRaw('post_id, MIN(first_link_id) as first_link_id, MAX(shared_categories) as shared_categories')
            ->groupBy('post_id');

        return Post::query()->select('posts.*')->published()
            ->joinSub($matches, 'related', 'related.post_id', '=', 'posts.id')
            ->where('posts.id', '<>', $postId)
            ->orderByRaw('CASE WHEN related.first_link_id IS NULL THEN 1 ELSE 0 END')
            ->orderBy('related.first_link_id')
            ->orderByDesc('related.shared_categories')
            ->orderByDesc('posts.date_published')
            ->orderByDesc('posts.id')
            ->with(['user.profile', 'categories', 'car', 'routeData'])->withCardStats()
            // сырая дата публикации для rd-карточек похожих записей
            ->addSelect('posts.date_published as published_raw')
            ->limit($limit)->get()->toArray();
    }

    public function search(string $query, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        $posts = Post::search($this->queryExpander->expand($query))
            ->query(fn (Builder $posts) => $posts->published()
                ->with(['user.profile', 'categories', 'car', 'routeData'])
                ->withCardStats()
                // сырая дата публикации: аксессор date_published отдаёт «2 недели назад»,
                // а карточкам нужна абсолютная дата («28 ноября 2026»); addSelect — после
                // withCardStats, иначе withAggregate не добавит posts.* и запрос потеряет id
                ->addSelect('posts.date_published as published_raw'))
            ->paginate($perPage, 'page', $page);

        return $posts->through(fn (Post $post) => $post->toArray());
    }

    public function searchSuggest(string $query, int $limit = 3): array
    {
        $posts = Post::search($this->queryExpander->expand($query))
            ->query(fn (Builder $posts) => $posts->published()
                ->select(['posts.id', 'posts.slug', 'posts.name', 'posts.image_path'])
                ->with(['categories' => fn ($categories) => $categories->select([
                    'categories.id', 'categories.name', 'categories.displayname',
                ])]))
            ->paginate($limit, 'page', 1);

        return [
            'items' => $posts->through(fn (Post $post) => $post->toArray())->items(),
            'total' => $posts->total(),
        ];
    }

    public function getPostsForSitemap(): array
    {
        return Post::select(['slug', 'name', 'image_path', 'caption'])->published()->orderByDesc('date_published')->get()->toArray();
    }

    public function incrementViews(int $postId): void
    {
        DB::table('posts')->where('id', $postId)->increment('views');
    }

    public function getTopPosts(int $count): array
    {
        return Post::with(['user.profile', 'categories'])->withCardStats()
            ->published()
            ->orderByDesc('date_published')
            ->take($count)
            ->get()
            ->toArray();
    }

    public function getPostsForPage(int $pageId, int $numberPosts): array
    {
        return Post::with(['user.profile', 'categories', 'car', 'routeData'])->withCardStats()
            // сырая дата публикации: аксессор date_published отдаёт «2 недели назад»,
            // а карточкам главной нужна абсолютная дата («28 ноября 2026»)
            ->addSelect('posts.date_published as published_raw')
            ->published()
            ->orderByDesc('date_published')
            ->orderByDesc('posts.id')
            ->skip(($pageId - 1) * $numberPosts)
            ->take($numberPosts)
            ->get()
            ->toArray();
    }

    public function paginateRankedPosts(PostOrder $order, int $page, int $perPage): LengthAwarePaginator
    {
        return $this->rankedPosts($order)->paginate($perPage, page: $page);
    }

    public function paginateUserPosts(int $userId, ?PostOrder $order, int $page, int $perPage): LengthAwarePaginator
    {
        $posts = Post::with(['user.profile', 'categories', 'car', 'routeData'])->withCardStats()
            // сырая дата публикации: аксессор date_published отдаёт «2 недели назад»,
            // а карточкам профиля нужна абсолютная дата («28 ноября 2026»)
            ->addSelect('posts.date_published as published_raw')
            ->published()
            ->where('posts.user_id', $userId);

        if ($order === null) {
            $posts->orderByDesc('posts.date_published')->orderByDesc('posts.id');
        } else {
            $this->applyRankedOrder($posts, $order);
        }

        return $posts->paginate($perPage, page: $page);
    }

    private function rankedPosts(PostOrder $order): Builder
    {
        $posts = Post::with(['user.profile', 'categories'])->withCardStats()
            ->published();

        $this->applyRankedOrder($posts, $order);

        return $posts;
    }

    private function applyRankedOrder(Builder $posts, PostOrder $order): void
    {
        match ($order) {
            PostOrder::Rating => $posts->orderByDesc('rating_count'),
            PostOrder::Comments => $posts->orderByDesc('comments_count'),
            PostOrder::Views => $posts->orderByDesc('views'),
        };

        if ($order !== PostOrder::Views) {
            $posts->orderByRaw('CASE WHEN posts.updated_at IS NULL THEN 1 ELSE 0 END')
                ->orderByDesc('posts.updated_at');
        }

        $posts->orderByDesc('posts.id');
    }

    public function getPublishedPostsCount(): int
    {
        return Post::published()->count();
    }
}
