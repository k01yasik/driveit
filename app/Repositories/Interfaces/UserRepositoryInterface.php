<?php

namespace App\Repositories\Interfaces;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface
{
    public function getCurrentUserWithProfile(int $id): array;

    public function getAllUsers(): array;

    public function getVerifiedUsers(): array;

    public function getUnverifiedUsers(): array;

    public function getBannedUsers(): array;

    public function getUserByUsername(string $username): array;

    public function getMessageUser(string $username): array;

    public function getAllPublicUsers(int $id): array;

    /** @return Collection пользователи с профилями по id (ключ — id) */
    public function getUsersWithProfiles(array $ids): Collection;

    public function paginatePublicUsers(int $viewerId, string $tab, string $q, int $perPage, int $page): LengthAwarePaginator;

    public function countPublicUsers(int $viewerId, string $tab, string $q): int;

    public function getAllUnbannedUsers(): array;
}
