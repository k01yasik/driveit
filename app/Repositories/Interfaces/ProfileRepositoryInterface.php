<?php

namespace App\Repositories\Interfaces;

use App\Profile;
use App\User;

interface ProfileRepositoryInterface
{
    public function initialize(User $user, string $avatarUrl): Profile;

    public function replaceAvatar(int $userId, string $avatarUrl): ?string;

    public function replaceCover(int $userId, string $coverUrl): ?string;

    public function update(int $userId, array $attributes): void;
}
