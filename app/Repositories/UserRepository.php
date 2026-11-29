<?php

namespace App\Repositories;

use App\Repositories\Interfaces\UserRepositoryInterface;
use App\User;
use App\Profile;

class UserRepository implements UserRepositoryInterface
{
    public function getCurrentUserWithProfile(int $id):array
    {
        return User::with('profile')->where('id', $id)->firstOrFail()->toArray();
    }

    /**
     * @return array
     */
    public function getAllUsers(): array
    {
        return User::with('profile', 'rip')->orderBy('id')->get()->toArray();
    }

    public function getVerifiedUsers(): array
    {
        return User::with('profile', 'rip')->whereNotNull('email_verified_at')->get()->toArray();
    }

    public function getUnverifiedUsers(): array
    {
        return User::with('profile', 'rip')->whereNull('email_verified_at')->get()->toArray();
    }

    public function getBannedUsers(): array
    {
        return User::with('profile', 'rip')->whereHas('rip')->get()->toArray();
    }

    public function getUserByUsername(string $username): array
    {
        return  User::with('profile', 'rip')->where('username', $username)->firstOrFail()->toArray();
    }

    public function getMessageUser(string $username): array
    {
        return User::with('profile')->where('username', $username)->firstOrFail()->toArray();
    }

    public function getAllPublicUsers(int $id): array
    {
        return Profile::with('user:id,username')
            ->where('public', true)
            ->where('user_id', '<>', $id)
            ->whereHas('user', fn ($users) => $users->whereDoesntHave('rip'))
            ->orderBy('user_id')
            ->get()
            ->toArray();
    }

    public function getUsersWithFriends(int $id): array
    {
        return User::with('friends')->findOrFail($id)->toArray();
    }

    public function getUserForAlbums(string $username): array
    {
        return User::with('profile', 'albums')->where('username', $username)->firstOrFail()->toArray();
    }

    public function getAllUnbannedUsers(): array
    {
        return User::with('profile')->whereDoesntHave('rip')->get()->toArray();
    }
}