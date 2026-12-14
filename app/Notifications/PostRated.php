<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Post;
use App\User;

/** Получатель: автор записи, которой поставили оценку. */
class PostRated extends UserNotification
{
    public function __construct(
        private readonly User $voter,
        private readonly Post $post,
    ) {
    }

    public function title(object $notifiable): string
    {
        return 'Ваша запись понравилась';
    }

    public function body(object $notifiable): string
    {
        return static::displayName($this->voter) . ' оценил вашу запись «' . (string) $this->post->name . '».';
    }

    public function icon(): string
    {
        return 'rating';
    }

    public function url(object $notifiable): ?string
    {
        if (!$this->post->isPublished()) {
            return route('user.posts.index', ['username' => $notifiable->username]);
        }

        return route('posts.show', ['slug' => $this->post->slug]);
    }

    public function actor(): ?User
    {
        return $this->voter;
    }
}
