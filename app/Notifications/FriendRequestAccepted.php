<?php

declare(strict_types=1);

namespace App\Notifications;

use App\User;

/** Получатель: тот, кто отправлял заявку и дождался подтверждения. */
class FriendRequestAccepted extends UserNotification
{
    public function __construct(private readonly User $accepter)
    {
    }

    public function title(object $notifiable): string
    {
        return 'Заявка принята';
    }

    public function body(object $notifiable): string
    {
        return static::displayName($this->accepter) . ' принял вашу заявку в друзья.';
    }

    public function icon(): string
    {
        return 'friend';
    }

    public function url(object $notifiable): ?string
    {
        return route('user.profile', ['username' => $this->accepter->username]);
    }

    public function actor(): ?User
    {
        return $this->accepter;
    }
}
