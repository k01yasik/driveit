<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Comment;
use App\User;

/** Получатель: пользователь, упомянутый через @username в комментарии. */
class MentionNotification extends UserNotification
{
    public function __construct(private readonly Comment $comment)
    {
    }

    public function title(object $notifiable): string
    {
        return 'Вас упомянули в комментарии';
    }

    public function body(object $notifiable): string
    {
        $preview = static::plainText($this->comment->message);
        $body = static::displayName($this->comment->user) . ' упомянул вас в комментарии к записи «'
            . (string) ($this->comment->post?->name ?? '') . '»';

        return $preview === '' ? $body . '.' : $body . ': ' . $preview;
    }

    public function icon(): string
    {
        return 'comment';
    }

    public function url(object $notifiable): ?string
    {
        $slug = $this->comment->post?->slug;
        if (! $slug) {
            return null;
        }

        return route('posts.show', ['slug' => $slug]) . '#comment-' . $this->comment->id;
    }

    public function actor(): ?User
    {
        return $this->comment->user;
    }
}
