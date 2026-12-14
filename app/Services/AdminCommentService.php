<?php

declare(strict_types=1);

namespace App\Services;

use App\Comment;
use App\Notifications\CommentReplyPublished;
use App\Notifications\PostCommentPublished;
use App\Repositories\Interfaces\CommentRepositoryInterface;
use App\User;

class AdminCommentService
{
    public function __construct(
        private CommentRepositoryInterface $commentRepository
    ) {}

    /**
     * Публикация/снятие комментария. Уведомления уходят только при публикации:
     * до модерации комментарий никто, кроме администратора, не видит.
     */
    public function publish(int $id): void
    {
        $this->commentRepository->toggleVerification($id);

        $comment = Comment::with(['user.profile', 'post'])->find($id);

        if ($comment === null || !$comment->is_verified) {
            return;
        }

        $this->notifyPublished($comment);
    }

    private function notifyPublished(Comment $comment): void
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
        if ($parentAuthor !== null && !$parentAuthor->is($commenter)) {
            $parentAuthor->notify(new CommentReplyPublished($comment));
        }

        if ($postAuthor !== null
            && !$postAuthor->is($commenter)
            && !($parentAuthor !== null && $parentAuthor->is($postAuthor))) {
            $postAuthor->notify(new PostCommentPublished($comment));
        }
    }
}
