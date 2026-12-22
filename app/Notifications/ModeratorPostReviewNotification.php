<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Post;

/** Получатель: администратор или модератор — запись отправлена на проверку. */
class ModeratorPostReviewNotification extends UserNotification
{
    public function __construct(private readonly Post $post)
    {
    }

    public function title(object $notifiable): string
    {
        return 'Запись на проверке';
    }

    public function body(object $notifiable): string
    {
        return 'Публикация «' . ($this->post->name ?: $this->post->title) . '» ждёт проверки модератора.';
    }

    public function icon(): string
    {
        return 'comment';
    }

    public function url(object $notifiable): ?string
    {
        return route('admin.posts', ['moderation' => 'pending']);
    }
}
