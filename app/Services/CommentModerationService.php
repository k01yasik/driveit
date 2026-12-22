<?php

declare(strict_types=1);

namespace App\Services;

use App\Comment;
use App\Notifications\CommentReplyPublished;
use App\Notifications\ModeratorCommentReviewNotification;
use App\Notifications\ModeratorSpamNotification;
use App\Notifications\PostCommentPublished;
use App\Repositories\Interfaces\CommentRepositoryInterface;
use App\User;
use Illuminate\Validation\ValidationException;

/**
 * Статусы комментариев: pending / published / hidden / spam.
 * is_verified синхронизируется для публичных выборок сайта.
 */
class CommentModerationService
{
    public function __construct(
        private readonly CommentRepositoryInterface $commentRepository,
        private readonly ModerationLogService $logs,
    ) {
    }

    /**
     * @throws ValidationException
     */
    public function setStatus(Comment $comment, string $status, ?User $moderator = null, ?string $reason = null): bool
    {
        if (! array_key_exists($status, Comment::STATUSES)) {
            throw ValidationException::withMessages(['status' => 'Неизвестный статус комментария.']);
        }

        $previous = (string) $comment->status;
        $wasPublished = (bool) $comment->is_verified;

        if ($previous === $status && $comment->moderation_reason === $reason) {
            return false;
        }

        $this->commentRepository->updateStatus($comment->id, $status, $moderator?->id, $reason);
        $comment->refresh();

        $this->logs->log('comment.' . $status, $comment, $moderator, [
            'from' => $previous,
            'to' => $status,
            'reason' => $reason,
        ]);

        if ($status === Comment::STATUS_PUBLISHED && ! $wasPublished) {
            $this->notifyPublished($comment->load(['user.profile', 'post']));
        }

        return true;
    }

    public function notifyModeratorsIfNeeded(Comment $comment, string $status, ?string $reason = null): void
    {
        if ($status === Comment::STATUS_SPAM) {
            $notification = new ModeratorSpamNotification($comment, $reason);
        } elseif ($reason !== null) {
            $notification = new ModeratorCommentReviewNotification($comment, $reason);
        } else {
            return;
        }

        User::query()
            ->whereHas('roles', fn ($roles) => $roles->whereIn('name', ['admin', 'moderator']))
            ->get()
            ->each(fn (User $staff) => $staff->notify($notification));
    }

    public function notifyPublished(Comment $comment): void
    {
        $post = $comment->post;
        $commenter = $comment->user;

        if ($post === null || $commenter === null) {
            return;
        }

        $postAuthor = User::find($post->user_id);
        $parentAuthor = $comment->parent_id === null
            ? null
            : Comment::with('user')->find($comment->parent_id)?->user;

        // Ответ конкретнее, чем «комментарий к записи»: если отвечали автору записи,
        // он получает одно уведомление, а не два.
        if ($parentAuthor !== null && ! $parentAuthor->is($commenter)) {
            $parentAuthor->notify(new CommentReplyPublished($comment));
        }

        if ($postAuthor !== null
            && ! $postAuthor->is($commenter)
            && ! ($parentAuthor !== null && $parentAuthor->is($postAuthor))) {
            $postAuthor->notify(new PostCommentPublished($comment));
        }

        $this->notifyMentions($comment, $commenter);
    }

    private function notifyMentions(Comment $comment, User $commenter): void
    {
        if (! preg_match_all('/@([A-Za-z0-9_.-]{3,50})/u', (string) $comment->message, $matches)) {
            return;
        }
        $usernames = array_values(array_unique($matches[1]));
        $mentioned = User::query()->whereIn('username', $usernames)->get();
        foreach ($mentioned as $user) {
            if ($user->is($commenter)) {
                continue;
            }
            $user->notify(new \App\Notifications\MentionNotification($comment));
        }
    }
}
