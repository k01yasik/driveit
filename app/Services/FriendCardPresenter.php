<?php

declare(strict_types=1);

namespace App\Services;

use App\User;

/**
 * Карточка человека в списках друзей, заявок и каталоге: имя из профиля (иначе логин),
 * аватар, город и «о себе». Инициалы для заглушки аватара считает компонент x-rd.ava.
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

    /**
     * Карточка по строке профиля из каталога (Profile::with('user:id,username')->toArray()).
     *
     * @param array<string, mixed> $profile
     * @return array{id: int, username: string, name: string, avatar: ?string, city: ?string, about: ?string}
     */
    public function profileRow(array $profile): array
    {
        $username = (string) ($profile['user']['username'] ?? '');
        $name = trim(($profile['first_name'] ?? '').' '.($profile['last_name'] ?? ''));
        $about = trim((string) ($profile['about'] ?? ''));

        return [
            'id' => (int) $profile['user_id'],
            'username' => $username,
            'name' => $name !== '' ? $name : $username,
            'avatar' => $profile['avatar'] ?? null,
            'city' => $profile['city'] ?? null,
            'about' => $about !== '' ? $about : null,
        ];
    }

    /**
     * Карточка по массиву пользователя (User::with('profile')->toArray()).
     *
     * @param array<string, mixed> $user
     * @return array{id: int, username: string, name: string, avatar: ?string, city: ?string}
     */
    public function fromArray(array $user): array
    {
        $profile = is_array($user['profile'] ?? null) ? $user['profile'] : [];
        $username = (string) ($user['username'] ?? '');
        $name = trim(($profile['first_name'] ?? '').' '.($profile['last_name'] ?? ''));

        return [
            'id' => (int) ($user['id'] ?? 0),
            'username' => $username,
            'name' => $name !== '' ? $name : $username,
            'avatar' => $profile['avatar'] ?? null,
            'city' => $profile['city'] ?? null,
        ];
    }
}
