<?php

namespace App\Repositories\Interfaces;

use App\Services\SortService\PostOrder;
use App\Post;
use App\Entities\Post as PostEntity;
use Illuminate\Contracts\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Database\Eloquent\Model as Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;

interface PostRepositoryInterface
{
    public function store(PostEntity $post, int $userId, array $postCategoriesId): void;

    public function update(PostEntity $post, int $postId, array $postCategoriesId): void;

    public function updateHtml(string $body, int $postId): void;

    public function getPostByIdWithUserData(int $postId): array;

    public function getPostByIdWithCategories(int $postId): array;

    public function getPostBySlugWithUserData(string $slug): array;

    public function getById(int $postId): array;

    public function getPaginatedPostsOrderedById(int $pageId, int $numberPosts): Paginator;

    public function getPaginatedPostsByCategoryId(int $categoryId, int $pageId, int $numberPosts): Paginator;

    public function getAllPublishedPosts(): array;

    public function getPostsByMonth(): array;

    public function getRelatedPosts(int $postId, int $limit): array;

    public function search(string $query, int $perPage = 10, int $page = 1): Paginator;

    /**
     * @return array{items: array, total: int}
     */
    public function searchSuggest(string $query, int $limit = 3): array;

    public function getPostsForSitemap(): array;

    public function incrementViews(int $postId): void;

    public function getTopPosts(int $count): array;

    public function getPostsForPage(int $pageId, int $numberPosts): array;

    public function getPublishedPostsCount(): int;

    public function paginateRankedPosts(PostOrder $order, int $page, int $perPage): Paginator;

    public function paginateUserPosts(int $userId, ?PostOrder $order, int $page, int $perPage): Paginator;

    public function getPostStatus(PostEntity $postEntity): bool;

    public function setPublication(int $postId, bool $published): void;

    public function setArchived(int $postId, bool $archived): void;
}
