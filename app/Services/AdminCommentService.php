<?php

declare(strict_types=1);

namespace App\Services;

use App\Comment;
use Illuminate\Support\Facades\Auth;

/**
 * Действия администратора над одним комментарием (кнопка «Одобрить/Скрыть»
 * в таблице): переключает опубликован ↔ скрыт.
 */
class AdminCommentService
{
    public function __construct(
        private readonly CommentModerationService $moderation
    ) {}

    public function publish(int $id): void
    {
        $comment = Comment::with(['user.profile', 'post'])->findOrFail($id);
        $isPublished = (bool) $comment->is_verified || $comment->status === Comment::STATUS_PUBLISHED;
        $status = $isPublished ? Comment::STATUS_HIDDEN : Comment::STATUS_PUBLISHED;

        $this->moderation->setStatus($comment, $status, Auth::user());
    }
}
