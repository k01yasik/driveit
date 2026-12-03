<?php

namespace App\Services;

use App\Repositories\Interfaces\PostRepositoryInterface;

class SuggestsService
{
    private const LIMIT = 3;

    public function __construct(
        private readonly PostRepositoryInterface $posts,
        private readonly PostService $postService,
    ) {
    }

    public function forPost(int $postId): array
    {
        return $this->postService->calculatePostStats(
            $this->posts->getRelatedPosts($postId, self::LIMIT)
        );
    }
}
