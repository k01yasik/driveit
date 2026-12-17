<?php

namespace App\Repositories;

use App\Profile;
use App\Repositories\Interfaces\ProfileRepositoryInterface;
use App\User;

class ProfileRepository implements ProfileRepositoryInterface
{
    public function initialize(User $user, string $avatarUrl): Profile
    {
        return $user->profile()->firstOrCreate([], ['avatar' => $avatarUrl, 'public' => false]);
    }

    public function replaceAvatar(int $userId, string $avatarUrl): ?string
    {
        $user = User::query()->lockForUpdate()->findOrFail($userId, ['id']);
        $profile = $user->profile()->lockForUpdate()->firstOrNew([], ['public' => false]);
        $previousUrl = $profile->avatar;
        $profile->avatar = $avatarUrl;
        if (!$profile->save()) {
            throw new \RuntimeException('Could not update the avatar.');
        }

        return $previousUrl;
    }

    public function replaceCover(int $userId, string $coverUrl): ?string
    {
        $user = User::query()->lockForUpdate()->findOrFail($userId, ['id']);
        $profile = $user->profile()->lockForUpdate()->firstOrNew([], [
            'public' => false,
            'avatar' => rtrim(config('app.url'), '/').'/storage/avatars/user.svg',
        ]);
        $previousUrl = $profile->cover;
        $profile->cover = $coverUrl;
        if (!$profile->save()) {
            throw new \RuntimeException('Could not update the cover.');
        }

        return $previousUrl;
    }

    public function update(int $userId, array $attributes): void
    {
        $profile = Profile::where('user_id', $userId)->firstOrFail();
        $profile->fill($attributes);

        if ($profile->isDirty()) {
            $profile->save();
        }
    }
}
