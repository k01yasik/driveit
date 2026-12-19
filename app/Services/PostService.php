<?php

namespace App\Services;

use App\Services\SortService\PostOrder;
use App\Entities\Post as PostEntity;
use App\Repositories\Interfaces\PostRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Post;
use App\Rating;
use Illuminate\Support\Facades\Auth;

class PostService
{
    private PostRepositoryInterface $postRepository;
    private PostCardPresenter $cardPresenter;

    public function __construct(PostRepositoryInterface $postRepository, PostCardPresenter $cardPresenter)
    {
        $this->postRepository = $postRepository;
        $this->cardPresenter = $cardPresenter;
    }

    public function countPostRating(array $rating): int
    {
        $count = 0;
        foreach ($rating as $r) {
            if ($r['rating'] == 1) {
                $count += 1;
            }
        }

        return $count;
    }

    public function countPostComments(array $comments): int
    {
        $count = 0;

        foreach ($comments as $c) {
            if (in_array($c['is_verified'], [true, 1, '1'], true)) {
                $count += 1;
            }
        }

        return $count;
    }

    public function getPaginatedPostsByCategoryId(int $categoryId, int $id): LengthAwarePaginator
    {
        $posts = $this->postRepository->getPaginatedPostsByCategoryId($categoryId, $id, config('pagination.postsPerPage'));
        $posts = $this->withPaginatedPostStats($posts);
        $categoryMap = $this->cardPresenter->categoryMap();

        return $posts
            ->setCollection($posts->getCollection()->map(fn (array $post) => $this->cardPresenter->present($post, $categoryMap)))
            ->withQueryString();
    }

    public function store(PostEntity $postEntity, int $userId, array $postCategoriesId): void
    {
        $this->postRepository->store($postEntity, $userId, $postCategoriesId);
    }

    public function update(PostEntity $postEntity, int $postId, array $postCategoriesId): void
    {
        $this->postRepository->update($postEntity, $postId, $postCategoriesId);
    }

    public function updateHtml(string $body, int $postId): void
    {
        $this->postRepository->updateHtml($body, $postId);
    }

    public function getPostByIdWithUserData(int $postId): array
    {
        return $this->postRepository->getPostByIdWithUserData($postId);
    }

    public function getPostBySlugWithUserData(string $slug): array
    {
        $post = $this->postRepository->getPostBySlugWithUserData($slug);
        return $this->calculatePostStats($post);
    }
    
    public function getById(int $postId): array
    {
        return $this->postRepository->getById($postId);
    }

    public function publish(int $postId): void
    {
        $this->postRepository->setPublication($postId, true);
    }

    public function unpublish(int $postId): void
    {
        $this->postRepository->setPublication($postId, false);
    }

    public function archive(int $postId): void
    {
        $this->postRepository->setArchived($postId, true);
    }

    public function restore(int $postId): void
    {
        $this->postRepository->setArchived($postId, false);
    }

    public function getPostByIdWithCategories(int $postId): array
    {
        return $this->postRepository->getPostByIdWithCategories($postId);
    }

    public function createPost(string $slug,
                               string $title,
                               string $description,
                               string $name,
                               string $caption,
                               string $body,
                               string $imagePath): PostEntity
    {
        return PostEntity::create(null, $slug, $title, $description, $name, $caption, $body, $imagePath);
    }

    public function restorePost(int $id,
                                string $slug,
                                string $title,
                                string $description,
                                string $name,
                                string $caption,
                                string $body,
                                string $imagePath,
                                bool $isPublished,
                                int $views,
                                string $datePablished): PostEntity
    {
        return PostEntity::restoreFromDb($id, $slug, $title, $description, $name, $caption, $body, $imagePath, $isPublished, $views, $datePablished);
    }

    public function getPaginatedPostsOrderedById(int $id): LengthAwarePaginator
    {
        return $this->postRepository->getPaginatedPostsOrderedById($id, config('pagination.postsPerPage'));
    }

    public function search(string $query, int $perPage, int $page = 1): LengthAwarePaginator
    {
        $posts = $this->postRepository->search($query, $perPage, $page);
        $categoryMap = $this->cardPresenter->categoryMap();

        return $posts
            ->setCollection($posts->getCollection()->map(fn (array $post) => $this->cardPresenter->present($post, $categoryMap)))
            ->withQueryString();
    }

    /**
     * Подсказки для выпадающей панели поиска в шапке: до $limit записей
     * и общее число найденных, чтобы фронт решал, нужна ли ссылка «Все результаты».
     *
     * @return array{items: list<array{id: int, name: string, url: string, type: ?string, image: ?string}>, total: int}
     */
    public function searchSuggest(string $query, int $limit = 3): array
    {
        $categoryMap = $this->cardPresenter->categoryMap();
        $result = $this->postRepository->searchSuggest($query, $limit);

        return [
            'items' => array_map(function (array $post) use ($categoryMap): array {
                $card = $this->cardPresenter->present($post, $categoryMap);

                return [
                    'id' => (int) $post['id'],
                    'name' => $post['name'],
                    'url' => route('posts.show', ['slug' => $post['slug']]),
                    'type' => $card['rd_type_label'] ?? null,
                    'image' => $post['image_path'] ?? null,
                ];
            }, $result['items']),
            'total' => (int) $result['total'],
        ];
    }

    public function getAllPosts(): array
    {
        return $this->postRepository->getAllPublishedPosts();
    }

    public function getPostsByMonth(): array
    {
        return $this->postRepository->getPostsByMonth();
    }

    public function incrementViews(int $postId): void
    {
        $this->postRepository->incrementViews($postId);
    }

    public function getPostsForSitemap(): array
    {
        return $this->postRepository->getPostsForSitemap();
    }

    public function getTopPosts(int $count): array
    {
        return $this->calculatePostStats($this->postRepository->getTopPosts($count));
    }

    public function calculatePostStats(array $posts): array
    {
        $single = array_key_exists('rating_count', $posts) || array_key_exists('rating', $posts);
        $cards = $single ? [$posts] : array_values($posts);
        $viewer = Auth::id();
        $ids = array_column($cards, 'id');
        $voted = $viewer !== null && $ids !== []
            ? Rating::where('user_id', $viewer)->where('rating', 1)->whereIn('post_id', $ids)
                ->pluck('post_id')->flip()->all()
            : [];

        foreach ($cards as &$card) {
            $card['rating_count'] ??= $this->countPostRating($card['rating'] ?? []);
            $card['comments_count'] ??= $this->countPostComments($card['comments'] ?? []);
            $card['viewer_voted'] = isset($voted[$card['id'] ?? 0]);
        }

        return $single ? $cards[0] : $cards;
    }

    public function withPaginatedPostStats(LengthAwarePaginator $posts): LengthAwarePaginator
    {
        $items = $posts->getCollection()->map(fn ($post) => $post->toArray())->all();

        return $posts->setCollection(collect($this->calculatePostStats($items)));
    }

    public function paginateRankedPosts(PostOrder $order, int $page): LengthAwarePaginator
    {
        $posts = $this->postRepository->paginateRankedPosts($order, $page, config('pagination.postsPerPage'));

        return $this->withPaginatedPostStats($posts);
    }

    public function paginateUserPosts(int $userId, ?PostOrder $order, int $page): LengthAwarePaginator
    {
        $posts = $this->postRepository->paginateUserPosts($userId, $order, $page, config('pagination.postsPerPage'));
        $categoryMap = $this->cardPresenter->categoryMap();

        return $posts
            ->setCollection($posts->getCollection()->map(fn (Post $post) => $this->cardPresenter->present($post->toArray(), $categoryMap)))
            ->withQueryString();
    }

    public function paginatePublishedPosts(int $page): LengthAwarePaginator
    {
        $perPage = config('pagination.postsPerPage');
        $posts = $this->calculatePostStats($this->postRepository->getPostsForPage($page, $perPage));

        return new LengthAwarePaginator($posts, $this->postRepository->getPublishedPostsCount(), $perPage, $page);
    }
}
