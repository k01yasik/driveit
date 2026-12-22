<?php

namespace App\Notifications;

use App\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NotificationDigest extends Notification
{
    /**
     * @param list<string> $lines
     */
    public function __construct(private readonly array $lines, private readonly string $periodLabel)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject('Сводка уведомлений DriveIt — ' . $this->periodLabel)
            ->line('Новые события за период:');

        foreach ($this->lines as $line) {
            $message->line('• ' . $line);
        }

        if ($notifiable instanceof User) {
            $message->action('Открыть уведомления', route('user.notifications', ['username' => $notifiable->username]));
        }

        return $message;
    }
}
