<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Post;
use App\User;

/** Получатель: автор публикации, решение по модерации. */
class PostModerationResult extends UserNotification
{
    public function __construct(
        private readonly Post $post,
        private readonly string $result,
        private readonly ?string $reason = null,
    ) {
    }

    public function title(object $notifiable): string
    {
        return match ($this->result) {
            'approved' => 'Публикация одобрена',
            'rejected' => 'Публикация отклонена',
            default => 'Публикация возвращена на доработку',
        };
    }

    public function body(object $notifiable): string
    {
        $title = (string) ($this->post->name ?: $this->post->title);

        $body = match ($this->result) {
            'approved' => 'Публикация «' . $title . '» прошла проверку и одобрена модератором.',
            'rejected' => 'Публикация «' . $title . '» отклонена модератором.',
            default => 'Публикация «' . $title . '» возвращена на доработку.',
        };

        if ($this->reason !== null && trim($this->reason) !== '') {
            $body .= ' Причина: ' . trim($this->reason);
        }

        return $body;
    }

    public function icon(): string
    {
        return 'comment';
    }

    public function url(object $notifiable): ?string
    {
        $username = $this->post->user?->username ?? ($notifiable instanceof User ? $notifiable->username : null);

        if ($username === null) {
            return null;
        }

        return route('user.posts.edit', ['username' => $username, 'post' => $this->post->id]);
    }
}
