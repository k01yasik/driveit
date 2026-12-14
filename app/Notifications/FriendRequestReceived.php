<?php

declare(strict_types=1);

namespace App\Notifications;

use App\User;

/** Получатель: тот, кому отправлена заявка в друзья. */
class FriendRequestReceived extends UserNotification
{
    public function __construct(private readonly User $sender)
    {
    }

    public function title(object $notifiable): string
    {
        return 'Заявка в друзья';
    }

    public function body(object $notifiable): string
    {
        return static::displayName($this->sender) . ' отправил вам заявку в друзья.';
    }

    public function icon(): string
    {
        return 'friend';
    }

    public function url(object $notifiable): ?string
    {
        return route('user.requests', ['username' => $notifiable->username]);
    }

    public function actor(): ?User
    {
        return $this->sender;
    }
}
