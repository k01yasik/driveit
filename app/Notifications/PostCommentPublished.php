<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Comment;
use App\User;

/** Получатель: автор записи, к которой опубликован комментарий. */
class PostCommentPublished extends UserNotification
{
    public function __construct(private readonly Comment $comment)
    {
    }

    public function title(object $notifiable): string
    {
        return 'Новый комментарий к записи';
    }

    public function body(object $notifiable): string
    {
        $preview = static::plainText($this->comment->message);
        $body = static::displayName($this->comment->user) . ' оставил комментарий к записи '
            . '«' . $this->postTitle() . '»';

        return $preview === '' ? $body . '.' : $body . ': ' . $preview;
    }

    public function icon(): string
    {
        return 'comment';
    }

    public function url(object $notifiable): ?string
    {
        return $this->postUrl($notifiable, '#comment-' . $this->comment->id);
    }

    public function actor(): ?User
    {
        return $this->comment->user;
    }

    private function postTitle(): string
    {
        return (string) ($this->comment->post?->name ?? '');
    }

    /** Черновик и отложенная запись публично недоступны — ведём автора к своим записям. */
    private function postUrl(object $notifiable, string $fragment = ''): string
    {
        $post = $this->comment->post;

        if ($post === null || !$post->isPublished()) {
            return route('user.posts.index', ['username' => $notifiable->username]);
        }

        return route('posts.show', ['slug' => $post->slug]) . $fragment;
    }
}
