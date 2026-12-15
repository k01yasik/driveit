<?php

declare(strict_types=1);

namespace App\Notifications;

use App\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Общее для всех уведомлений DriveIt: единый контракт полезной нагрузки в таблице
 * notifications и русские тексты, которые хранятся готовыми (сайт одноязычный).
 *
 * Полезная нагрузка: title (строка меню), body (полный текст страницы), url (куда ведёт
 * уведомление), notification_url (страница самого уведомления), icon (ключ иконки меню,
 * см. components/rd/notification-icon), actor.
 */
abstract class UserNotification extends Notification
{
    /**
     * Запись в таблицу notifications + рассылка по Reverb: канал задаёт получатель
     * (User::receivesBroadcastNotificationsOn — приватный user.{id}).
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /** Заголовок строки в меню и на странице уведомлений. */
    abstract public function title(object $notifiable): string;

    /** Полный текст уведомления для страницы просмотра. */
    abstract public function body(object $notifiable): string;

    /** Ключ иконки меню. */
    abstract public function icon(): string;

    /** Куда ведёт уведомление; null — уведомление без ссылки. */
    public function url(object $notifiable): ?string
    {
        return null;
    }

    /**
     * Страница самого уведомления: там полный текст, и переход помечает его прочитанным
     * (NotificationController::show). Меню колокольчика ведёт сюда, а ссылка на объект
     * уведомления остаётся на этой странице кнопкой «Перейти».
     */
    protected function notificationUrl(object $notifiable): ?string
    {
        if (! $notifiable instanceof User || $this->id === null) {
            return null;
        }

        return route('user.notifications.show', [
            'username' => $notifiable->username,
            'notification' => $this->id,
        ]);
    }

    /** Кто вызвал уведомление. */
    public function actor(): ?User
    {
        return null;
    }

    /**
     * Служебные поля полезной нагрузки (например reminder_id для дедупликации).
     *
     * @return array<string, mixed>
     */
    protected function extraData(object $notifiable): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $actor = $this->actor();

        return array_merge([
            'title' => $this->title($notifiable),
            'body' => $this->body($notifiable),
            'url' => $this->url($notifiable),
            'notification_url' => $this->notificationUrl($notifiable),
            'icon' => $this->icon(),
            'actor' => $actor === null ? null : [
                'id' => $actor->id,
                'username' => $actor->username,
                'name' => static::displayName($actor),
            ],
        ], $this->extraData($notifiable));
    }

    /** Имя для текста уведомления: имя и фамилия из профиля, иначе логин. */
    protected static function displayName(?User $user): string
    {
        if ($user === null) {
            return '';
        }

        $name = trim(($user->profile?->first_name ?? '') . ' ' . ($user->profile?->last_name ?? ''));

        return $name !== '' ? $name : (string) $user->username;
    }

    /** Текст сообщения/комментария приходит HTML-ом — в уведомление идёт голая строка. */
    protected static function plainText(?string $html, int $limit = 160): string
    {
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return $text === '' ? '' : Str::limit($text, $limit);
    }
}
