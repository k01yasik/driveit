<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Message;
use App\User;

/** Получатель: адресат личного сообщения. */
class MessageReceived extends UserNotification
{
    public function __construct(
        private readonly User $sender,
        private readonly Message $message,
    ) {
    }

    public function title(object $notifiable): string
    {
        return 'Новое сообщение';
    }

    public function body(object $notifiable): string
    {
        $preview = static::plainText($this->message->text);

        return static::displayName($this->sender) . ': ' . ($preview === '' ? 'вложение' : $preview);
    }

    public function icon(): string
    {
        return 'message';
    }

    public function url(object $notifiable): ?string
    {
        return route('user.friend.messages', [
            'username' => $notifiable->username,
            'friend' => $this->sender->username,
        ]);
    }

    public function actor(): ?User
    {
        return $this->sender;
    }
}
