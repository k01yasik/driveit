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

    private function rememberListing(string $key, callable $load, bool $withViews = true): array
    {
        $rows = Cache::get($key);

        if ($rows === null) {
            $next = Post::nextScheduledPublication();
            $expiresAt = now()->addSeconds(self::LISTING_TTL);
            $rows = $load();
            if ($withViews) {
                foreach ($rows as &$row) {
                    unset($row['views']);
                }
                unset($row);
            }
            Cache::put($key, $rows, $next !== null && $next->lt($expiresAt) ? $next : $expiresAt);
        }

        $ids = $withViews ? array_column($rows, 'id') : [];
        if ($ids !== []) {
            $views = DB::table('posts')->whereIn('id', $ids)->pluck('views', 'id');
            foreach ($rows as &$row) {
                $row['views'] = (int) ($views[$row['id']] ?? 0);
            }
        }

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

    public function update(PostEntity $post, int $userId, int $postId, array $postCategoriesId): void
    {
        $this->postRepository->update($post, $userId, $postId, $postCategoriesId);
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

    public function getPaginatedPostsOrderedById(int $pageId, int $numberPosts): array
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

    public function getPostsForShow(string $slug): array
    {
        return $this->postRepository->getPostsForShow($slug);
    }

    public function getSuggests(array $ids): array
    {
        return $this->postRepository->getSuggests($ids);
    }

    public function search(string $query): array
    {
        return $this->postRepository->search($query);
    }

    public function getPostsForSitemap(): array
    {
        return $this->rememberListing(self::listingCacheKey('sitemap'),
            fn () => $this->postRepository->getPostsForSitemap(), withViews: false);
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

    public function getPostsCount(): int
    {
        return $this->postRepository->getPostsCount();
    }

    public function getPublishedPostsCount(): int
    {
        return $this->postRepository->getPublishedPostsCount();
    }

    public function paginateRankedPosts(PostOrder $order, int $page, int $perPage): Paginator
    {
        return $this->postRepository->paginateRankedPosts($order, $page, $perPage);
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
