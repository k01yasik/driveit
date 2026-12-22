<?php

declare(strict_types=1);

namespace App\Services;

use App\Notifications\ModeratorPostReviewNotification;
use App\Notifications\PostModerationResult;
use App\Post;
use App\PostModeration;
use App\User;
use Illuminate\Validation\ValidationException;

/**
 * Модерация публикаций: отправка на проверку, одобрение, отклонение,
 * возврат автору на доработку и повторная проверка после редактирования.
 */
class PostModerationService
{
    public function __construct(
        private readonly ModerationLogService $logs,
        private readonly SettingsService $settings,
    ) {
    }

    public function submit(Post $post, ?User $moderator = null): void
    {
        $post->forceFill([
            'moderation_status' => Post::MODERATION_PENDING,
            'submitted_at' => now(),
            'moderated_by' => null,
            'moderated_at' => null,
            'moderation_reason' => null,
        ])->save();

        PostModeration::create([
            'post_id' => $post->id,
            'moderator_id' => $moderator?->id,
            'action' => 'submitted',
        ]);
        $this->logs->log('post.submitted', $post, $moderator);
        $this->notifyModerators($post);
    }

    public function approve(Post $post, User $moderator, ?string $reason = null): void
    {
        $post->forceFill([
            'moderation_status' => Post::MODERATION_APPROVED,
            'moderated_by' => $moderator->id,
            'moderated_at' => now(),
            'moderation_reason' => $reason,
        ])->save();

        PostModeration::create([
            'post_id' => $post->id,
            'moderator_id' => $moderator->id,
            'action' => 'approved',
            'reason' => $reason,
        ]);
        $this->logs->log('post.approved', $post, $moderator);
        $this->notifyAuthor($post, 'approved', $reason);
    }

    public function reject(Post $post, User $moderator, string $reason): void
    {
        $post->forceFill([
            'moderation_status' => Post::MODERATION_REJECTED,
            'is_published' => false,
            'moderated_by' => $moderator->id,
            'moderated_at' => now(),
            'moderation_reason' => $reason,
        ])->save();

        PostModeration::create([
            'post_id' => $post->id,
            'moderator_id' => $moderator->id,
            'action' => 'rejected',
            'reason' => $reason,
        ]);
        $this->logs->log('post.rejected', $post, $moderator, ['reason' => $reason]);
        $this->notifyAuthor($post, 'rejected', $reason);
    }

    public function returnToRevision(Post $post, User $moderator, string $reason): void
    {
        $post->forceFill([
            'moderation_status' => Post::MODERATION_REVISION,
            'moderated_by' => $moderator->id,
            'moderated_at' => now(),
            'moderation_reason' => $reason,
        ])->save();

        PostModeration::create([
            'post_id' => $post->id,
            'moderator_id' => $moderator->id,
            'action' => 'revision',
            'reason' => $reason,
        ]);
        $this->logs->log('post.revision', $post, $moderator, ['reason' => $reason]);
        $this->notifyAuthor($post, 'revision', $reason);
    }

    /**
     * Повторная проверка после редактирования ранее одобренной записи.
     */
    public function resubmitAfterEdit(Post $post): void
    {
        $post->forceFill([
            'moderation_status' => Post::MODERATION_PENDING,
            'submitted_at' => now(),
            'moderated_by' => null,
            'moderated_at' => null,
            'moderation_reason' => null,
        ])->save();

        PostModeration::create([
            'post_id' => $post->id,
            'action' => 'resubmitted',
        ]);
        $this->logs->log('post.resubmitted', $post);
        $this->notifyModerators($post);
    }

    /**
     * @throws ValidationException
     */
    public function handleAction(Post $post, string $action, User $moderator, ?string $reason = null): void
    {
        $reason = $reason !== null ? trim($reason) : null;

        match ($action) {
            'submit' => $this->submit($post, $moderator),
            'approve' => $this->approve($post, $moderator, $reason),
            'reject' => $this->requireReason($reason, 'Укажите причину отклонения.', fn () => $this->reject($post, $moderator, $reason)),
            'revision' => $this->requireReason($reason, 'Укажите, что нужно доработать.', fn () => $this->returnToRevision($post, $moderator, $reason)),
            default => throw ValidationException::withMessages(['action' => 'Неизвестное действие модерации.']),
        };
    }

    /**
     * @param callable(): void $callback
     */
    private function requireReason(?string $reason, string $message, callable $callback): void
    {
        if ($reason === null || mb_strlen($reason) < 3) {
            throw ValidationException::withMessages(['reason' => $message]);
        }

        $callback();
    }

    private function notifyAuthor(Post $post, string $result, ?string $reason): void
    {
        $author = $post->user;

        if ($author === null) {
            return;
        }

        if (! (bool) $this->settings->get('moderation.reject_reason', true) && in_array($result, ['rejected', 'revision'], true)) {
            $reason = null;
        }

        $author->notify(new PostModerationResult($post, $result, $reason));
    }

    private function notifyModerators(Post $post): void
    {
        $notification = new ModeratorPostReviewNotification($post);

        User::query()
            ->whereHas('roles', fn ($roles) => $roles->whereIn('name', ['admin', 'moderator']))
            ->get()
            ->each(fn (User $staff) => $staff->notify($notification));
    }
}
