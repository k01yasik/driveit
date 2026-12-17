<?php
/**
 * Created by PhpStorm.
 * User: Bzdykin
 * Date: 24.11.2019
 * Time: 21:28
 */

namespace App\Repositories;

use App\Services\SortService\PostOrder;
use App\Post;
use App\Entities\Post as PostEntity;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Repositories\Interfaces\PostRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;

final class CachedPostRepository implements PostRepositoryInterface
{
    private const LISTING_TTL = 3600;
    private const LISTING_VERSION_KEY = 'post-listings-version';

    public static function invalidateListings(): void
    {
        Cache::forever(self::LISTING_VERSION_KEY, bin2hex(random_bytes(16)));
    }

    private static function listingCacheKey(string $suffix): string
    {
        $version = Cache::get(self::LISTING_VERSION_KEY);
        if ($version === null) {
            $candidate = bin2hex(random_bytes(16));
            Cache::add(self::LISTING_VERSION_KEY, $candidate, self::LISTING_TTL);
            $version = Cache::get(self::LISTING_VERSION_KEY, $candidate);
        }

        return "post-listings:v2:{$version}:{$suffix}";
    }

    private function rememberListing(string $key, callable $load, bool $withLiveStats = true): array
    {
        $rows = Cache::get($key);

        if ($rows === null) {
            $next = Post::nextScheduledPublication();
            $expiresAt = now()->addSeconds(self::LISTING_TTL);
            $rows = $load();
            if ($withLiveStats) {
                foreach ($rows as &$row) {
                    unset($row['views'], $row['rating_count'], $row['comments_count']);
                }
                unset($row);
            }
            Cache::put($key, $rows, $next !== null && $next->lt($expiresAt) ? $next : $expiresAt);
        }

        return $withLiveStats ? self::withLiveStats($rows) : $rows;
    }

    /**
     * Счётчики карточек (просмотры, лайки, комментарии) всегда читаются из БД,
     * чтобы кэш списка не показывал устаревшие значения.
     */
    private static function withLiveStats(array $rows): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', array_column($rows, 'id')),
            fn (int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return $rows;
        }

        $stats = DB::table('posts')
            ->whereIn('posts.id', $ids)
            ->select(['posts.id', 'posts.views'])
            ->selectSub(fn ($votes) => $votes->from('ratings')->selectRaw('COUNT(*)')
                ->whereColumn('ratings.post_id', 'posts.id')->where('rating', 1), 'rating_count')
            ->selectSub(fn ($comments) => $comments->from('comments')->selectRaw('COUNT(*)')
                ->whereColumn('comments.post_id', 'posts.id')->where('is_verified', true), 'comments_count')
            ->get()
            ->keyBy('id');

        foreach ($rows as &$row) {
            $stat = $stats[(int) ($row['id'] ?? 0)] ?? null;
            if ($stat === null) {
                continue;
            }
            $row['views'] = (int) $stat->views;
            $row['rating_count'] = (int) $stat->rating_count;
            $row['comments_count'] = (int) $stat->comments_count;
        }
        unset($row);

        return $rows;
    }

    protected PostRepositoryInterface $postRepository;

    public function __construct(PostRepositoryInterface $postRepository)
    {
        $this->postRepository = $postRepository;
    }

    public function store(PostEntity $post, int $userId, array $postCategoriesId): void
    {
        $this->postRepository->store($post, $userId, $postCategoriesId);
    }

    public function update(PostEntity $post, int $postId, array $postCategoriesId): void
    {
        $this->postRepository->update($post, $postId, $postCategoriesId);
    }

    public function updateHtml(string $body, int $postId): void
    {
        $this->postRepository->updateHtml($body, $postId);
    }

    public function getPostByIdWithUserData(int $postId): array
    {
        return $this->postRepository->getPostByIdWithUserData($postId);
    }

    public function getPostByIdWithCategories(int $postId): array
    {
        return $this->postRepository->getPostByIdWithCategories($postId);
    }

    public function getPostBySlugWithUserData(string $slug): array
    {
        return $this->postRepository->getPostBySlugWithUserData($slug);
    }

    public function getById(int $postId): array
    {
        return $this->postRepository->getById($postId);
    }

    public function getPaginatedPostsOrderedById(int $pageId, int $numberPosts): Paginator
    {
        return $this->postRepository->getPaginatedPostsOrderedById($pageId, $numberPosts);
    }

    public function getPaginatedPostsByCategoryId(int $categoryId, int $pageId, int $numberPosts): Paginator
    {
        return $this->postRepository->getPaginatedPostsByCategoryId($categoryId, $pageId, $numberPosts);
    }

    public function getAllPublishedPosts(): array
    {
        return $this->rememberListing(self::listingCacheKey('all'), function () {
            return $this->postRepository->getAllPublishedPosts();
        });
    }

    public function getPostsByMonth(): array
    {
        return $this->rememberListing(self::listingCacheKey('monthly-comments:'.now()->format('Y-m')), function () {
            return $this->postRepository->getPostsByMonth();
        });
    }

    public function getRelatedPosts(int $postId, int $limit): array
    {
        return $this->postRepository->getRelatedPosts($postId, $limit);
    }

    public function search(string $query, int $perPage = 10, int $page = 1): Paginator
    {
        return $this->postRepository->search($query, $perPage, $page);
    }

    public function searchSuggest(string $query, int $limit = 3): array
    {
        return $this->postRepository->searchSuggest($query, $limit);
    }

    public function getPostsForSitemap(): array
    {
        return $this->rememberListing(self::listingCacheKey('sitemap'),
            fn () => $this->postRepository->getPostsForSitemap(), withLiveStats: false);
    }

    public function incrementViews(int $postId): void
    {
        $this->postRepository->incrementViews($postId);
    }

    public function getTopPosts(int $count): array
    {
        return $this->rememberListing(
            self::listingCacheKey("top:{$count}"),
            fn () => $this->postRepository->getTopPosts($count)
        );
    }

    public function getPostsForPage(int $pageId, int $numberPosts): array
    {
        return $this->rememberListing(
            self::listingCacheKey("page:{$pageId}:{$numberPosts}"),
            fn () => $this->postRepository->getPostsForPage($pageId, $numberPosts)
        );
    }

    public function getPublishedPostsCount(): int
    {
        return $this->postRepository->getPublishedPostsCount();
    }

    public function paginateRankedPosts(PostOrder $order, int $page, int $perPage): Paginator
    {
        return $this->postRepository->paginateRankedPosts($order, $page, $perPage);
    }

    public function paginateUserPosts(int $userId, ?PostOrder $order, int $page, int $perPage): Paginator
    {
        return $this->postRepository->paginateUserPosts($userId, $order, $page, $perPage);
    }

    public function getPostStatus(PostEntity $postEntity): bool
    {
        return $this->postRepository->getPostStatus($postEntity);
    }

    public function setPublication(int $postId, bool $published): void
    {
        $this->postRepository->setPublication($postId, $published);
    }

    public function setArchived(int $postId, bool $archived): void
    {
        $this->postRepository->setArchived($postId, $archived);
    }
}
