<?php

namespace App\Services;

use App\Notifications\PostRated;
use App\Post;
use App\Repositories\Interfaces\RatingRepositoryInterface;
use App\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RatingService
{
    public function __construct(private RatingRepositoryInterface $ratingRepository)
    {
    }

    public function toggleRating(int $postId, int $userId): int
    {
        return $this->toggleWithStatus($postId, $userId)['count'];
    }

    /** @return array{count: int, voted: bool} */
    public function toggleWithStatus(int $postId, int $userId): array
    {
        $result = $this->ratingRepository->toggle($postId, $userId);

        if ($result['activated'] ?? false) {
            $this->notifyPostAuthor($postId, $userId);
        }

        return ['count' => $result['count'], 'voted' => $result['voted']];
    }

    public function topPosts(int $days, int $perPage): LengthAwarePaginator
    {
        $until = now()->toImmutable();

        return $this->ratingRepository->paginateTopPosts($until->subDays($days), $until, $perPage);
    }

    public function calculatePostRating(int $postId): int
    {
        return $this->ratingRepository->countActiveVotes($postId);
    }

    /** Уведомление автору записи о новой оценке; себя и снятую оценку не уведомляем. */
    private function notifyPostAuthor(int $postId, int $voterId): void
    {
        $post = Post::with('user')->find($postId);
        $voter = User::find($voterId);

        if ($post === null || $voter === null || $post->user === null || $post->user->is($voter)) {
            return;
        }

        $post->user->notify(new PostRated($voter, $post));
    }
}
