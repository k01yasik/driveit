<?php

declare(strict_types=1);

namespace App\Services;

use App\Comment;
use App\Repositories\Interfaces\CommentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\DTO\CommentDTO;
use App\DTO\CommentStoreResultDTO;
use App\Services\SettingsService;

class CommentService
{
    private CommentRepositoryInterface $commentRepository;

    public function __construct(
        CommentRepositoryInterface $commentRepository,
        private CommentModerationPolicy $moderationPolicy,
        private CommentModerationService $moderationService,
        private SettingsService $settings,
    ) {
        $this->commentRepository = $commentRepository;
    }

    /**
     * Get nested comments structure for a post
     */
    public function getNestedComments(int $postId): array
    {
        $comments = $this->commentRepository->getByPostId($postId);
        return $this->buildNestedStructure($comments);
    }

    /**
     * Build nested comments structure recursively
     */
    private function buildNestedStructure(array $comments, ?int $parentId = null, int $level = 0): array
    {
        $result = [];
        
        foreach ($comments as $comment) {
            if ($comment['parent_id'] === $parentId) {
                $comment['children'] = $this->buildNestedStructure(
                    $comments, 
                    $comment['id'], 
                    $level + 1
                );
                $result[] = $comment;
            }
        }

        return $result;
    }

    public function getUnpublishedComments(): array
    {
        return $this->commentRepository->getUnverified();
    }

    public function getCommentsVerifiedCount(): int
    {
        return $this->commentRepository->getVerifiedCount();
    }

    public function getCommentsNotVerifiedCount(): int
    {
        return $this->commentRepository->getUnverifiedCount();
    }

    public function getPaginatedComments(int $page, ?bool $verified = null): LengthAwarePaginator
    {
        return $this->commentRepository->getPaginated($page, $verified);
    }

    public function editMessage(Comment $comment, string $message): bool
    {
        $message = clean($message);

        if (blank(trim(html_entity_decode(strip_tags($message)), " \t\n\r\0\x0B\xc2\xa0"))) {
            throw ValidationException::withMessages(['message' => __('The message field is required.')]);
        }

        if ($message === $comment->message) {
            return false;
        }

        $this->commentRepository->updateMessage(
            $comment->id,
            $message,
            (bool) $this->settings->get('moderation.recheck_comments', true)
        );

        return true;
    }

    public function store(CommentDTO $commentData): CommentStoreResultDTO
    {
        $user = Auth::user();
        
        $message = clean($commentData->message);
        $userId = (int) $commentData->userId;

        $interval = (int) $this->settings->get('moderation.comment_interval', 30);
        if ($interval > 0) {
            $lastAt = $this->commentRepository->lastCommentAt($userId);
            if ($lastAt !== null) {
                $elapsed = now()->timestamp - strtotime($lastAt);
                if ($elapsed >= 0 && $elapsed < $interval) {
                    $wait = max(1, $interval - $elapsed);
                    throw ValidationException::withMessages([
                        'message' => 'Слишком часто. Новый комментарий можно отправить через ' . $wait . ' сек.',
                    ]);
                }
            }
        }

        if ((bool) $this->settings->get('moderation.block_repeats', true)
            && $this->commentRepository->hasRecentDuplicate($userId, $message, 60)) {
            throw ValidationException::withMessages([
                'message' => 'Вы уже отправляли такой комментарий. Не повторяйте сообщения.',
            ]);
        }

        $inspection = $this->moderationPolicy->inspect($message, $this->commentRepository->countByUser($userId));

        $savedComment = $this->commentRepository->create(new CommentDTO(
            userId: $commentData->userId,
            postId: $commentData->postId,
            message: $message,
            level: $commentData->level,
            parentId: $commentData->parentId
        ));

        if ($inspection['status'] !== Comment::STATUS_PENDING || $inspection['reason'] !== null) {
            $created = Comment::query()->find($savedComment['id'] ?? 0);
            if ($created !== null) {
                $this->moderationService->setStatus($created, $inspection['status'], null, $inspection['reason']);
                $this->moderationService->notifyModeratorsIfNeeded($created, $inspection['status'], $inspection['reason']);
            }
        }

        return new CommentStoreResultDTO(
            id: (int) ($savedComment['id'] ?? 0),
            level: $savedComment['level'],
            username: $user->username,
            avatar: $savedComment['user']['profile']['avatar'] ?? '',
            url: route('user.profile', ['username' => $user->username]),
            createdAt: $savedComment['created_at'],
            message: __('Comment was sent for moderation.')
        );
    }
}
