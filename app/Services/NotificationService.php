<?php

declare(strict_types=1);

namespace App\Services;

use App\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

/**
 * Чтение и пометка уведомлений пользователя.
 *
 * Записи ведёт штатный database-канал Laravel (см. миграцию create_notifications),
 * поэтому отдельного репозитория нет: выборки идут по морфной связи User::notifications()
 * и по составному индексу notifications_recipient_read_created_index.
 */
final class NotificationService
{
    /** Сколько последних уведомлений показывает меню в шапке. */
    public const MENU_LIMIT = 5;

    public const PER_PAGE = 20;

    /** @return array{unread: int, latest: Collection<int, DatabaseNotification>} */
    public function headerData(User $user): array
    {
        return [
            'unread' => $this->unreadCount($user),
            'latest' => $user->notifications()->limit(self::MENU_LIMIT)->get(),
        ];
    }

    public function unreadCount(User $user): int
    {
        return $user->unreadNotifications()->count();
    }

    public function paginate(User $user): LengthAwarePaginator
    {
        return $user->notifications()->paginate(self::PER_PAGE)->withQueryString();
    }

    /** Уведомление текущего пользователя; чужое или несуществующее — 404. */
    public function findForUser(User $user, string $id): DatabaseNotification
    {
        return $user->notifications()->findOrFail($id);
    }

    public function markRead(DatabaseNotification $notification): void
    {
        if ($notification->read_at === null) {
            $notification->markAsRead();
        }
    }

    /** @return int число помеченных прочитанными записей */
    public function markAllRead(User $user): int
    {
        return $user->unreadNotifications()->update(['read_at' => now()]);
    }
}
