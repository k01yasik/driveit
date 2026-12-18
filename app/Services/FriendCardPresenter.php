<?php

declare(strict_types=1);

namespace App\Services;

use App\User;

/**
 * Карточка человека в списках друзей и заявок: имя из профиля (иначе логин),
 * аватар и город. Инициалы для заглушки аватара считает компонент x-rd.ava.
 */
class FriendCardPresenter
{
    /** @return array{id: int, username: string, name: string, avatar: ?string, city: ?string} */
    public function person(User $user): array
    {
        $user->loadMissing('profile');
        $name = trim(($user->profile?->first_name ?? '').' '.($user->profile?->last_name ?? ''));

        return [
            'id' => $user->id,
            'username' => (string) $user->username,
            'name' => $name !== '' ? $name : (string) $user->username,
            'avatar' => $user->profile?->avatar,
            'city' => $user->profile?->city,
        ];
    }
}
