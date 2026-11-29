<?php

namespace App\Repositories;

use App\Favorite;
use App\Image;
use App\Repositories\Interfaces\FavoriteRepositoryInterface;
use Illuminate\Support\Facades\DB;

class FavoriteRepository implements FavoriteRepositoryInterface
{
    public function deleteAllForImage(int $imageId): void
    {
        Favorite::where('image_id', $imageId)->delete();
    }

    public function getFavoritesCountForImage(int $imageId): int
    {
        return Favorite::where('image_id', $imageId)->count();
    }

    public function removeFavorite(int $userId, int $imageId): bool
    {
        return Favorite::where('user_id', $userId)->where('image_id', $imageId)->delete() > 0;
    }

    public function addFavorite(int $userId, int $imageId): bool
    {
        return DB::transaction(function () use ($userId, $imageId): bool {
            Image::whereHas('album', fn ($album) => $album->where(
                fn ($visible) => $visible->where('user_id', $userId)
                    ->orWhereHas('user.profile', fn ($profile) => $profile->where('public', true))
            ))->lockForUpdate()->findOrFail($imageId);

            return Favorite::firstOrCreate(['user_id' => $userId, 'image_id' => $imageId])->wasRecentlyCreated;
        }, 3);
    }
}
