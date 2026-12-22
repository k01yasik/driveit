<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Comment;

/** Получатель: администратор или модератор — комментарий ждёт проверки. */
class ModeratorCommentReviewNotification extends UserNotification
{
    public function __construct(
        private readonly Comment $comment,
        private readonly ?string $reason = null,
    ) {
    }

    public function title(object $notifiable): string
    {
        return 'Комментарий на проверке';
    }

    public function body(object $notifiable): string
    {
        $text = static::plainText($this->comment->message, 80);
        $body = 'Комментарий «' . $text . '» ждёт проверки.';

        return $this->reason ? $body . ' ' . $this->reason : $body;
    }

    public function icon(): string
    {
        return 'comment';
    }

    public function url(object $notifiable): ?string
    {
        return route('admin.comments.unpublished');
    }
}
