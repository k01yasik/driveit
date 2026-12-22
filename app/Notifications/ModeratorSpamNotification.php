<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Comment;

/** Получатель: администратор или модератор — подозрение на спам. */
class ModeratorSpamNotification extends UserNotification
{
    public function __construct(
        private readonly Comment $comment,
        private readonly ?string $reason = null,
    ) {
    }

    public function title(object $notifiable): string
    {
        return 'Подозрение на спам';
    }

    public function body(object $notifiable): string
    {
        $text = static::plainText($this->comment->message, 80);
        $body = 'Комментарий «' . $text . '» помечен как спам.';

        return $this->reason ? $body . ' ' . $this->reason : $body;
    }

    public function icon(): string
    {
        return 'comment';
    }

    public function url(object $notifiable): ?string
    {
        return route('admin.comments.spam');
    }
}
