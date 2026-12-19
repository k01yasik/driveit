<?php

namespace App\Services;

use App\Repositories\Interfaces\PostRepositoryInterface;

class SuggestsService
{
    private const LIMIT = 3;

    public function __construct(
        private readonly PostRepositoryInterface $posts,
        private readonly PostService $postService,
        private readonly PostCardPresenter $presenter,
    ) {
    }

    public function forPost(int $postId): array
    {
        $cards = $this->postService->calculatePostStats(
            $this->posts->getRelatedPosts($postId, self::LIMIT)
        );
        $categoryMap = $this->presenter->categoryMap();

        return array_map(fn (array $post) => $this->presenter->present($post, $categoryMap), $cards);
    }
}
