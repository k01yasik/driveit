<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Comment;
use App\User;

/** Получатель: автор комментария, на который ответили. */
class CommentReplyPublished extends UserNotification
{
    public function __construct(private readonly Comment $comment)
    {
    }

    public function title(object $notifiable): string
    {
        return 'Ответ на ваш комментарий';
    }

    public function body(object $notifiable): string
    {
        $preview = static::plainText($this->comment->message);
        $body = static::displayName($this->comment->user) . ' ответил на ваш комментарий к записи '
            . '«' . (string) ($this->comment->post?->name ?? '') . '»';

        return $preview === '' ? $body . '.' : $body . ': ' . $preview;
    }

    public function icon(): string
    {
        return 'reply';
    }

    public function url(object $notifiable): ?string
    {
        $post = $this->comment->post;

        if ($post === null || !$post->isPublished()) {
            return route('user.posts.index', ['username' => $notifiable->username]);
        }

        return route('posts.show', ['slug' => $post->slug]) . '#comment-' . $this->comment->id;
    }

    public function actor(): ?User
    {
        return $this->comment->user;
    }
}
