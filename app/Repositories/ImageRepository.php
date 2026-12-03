<?php

namespace App\Repositories;

use App\Image;
use App\Repositories\Interfaces\ImageRepositoryInterface;
use RuntimeException;

class ImageRepository implements ImageRepositoryInterface
{
    public function create(array $imageData): Image
    {
        $image = new Image($imageData);
        if (!$image->save()) {
            throw new RuntimeException('Could not save the image.');
        }

        return $image;
    }

    public function findOwnedForUpdate(int $userId, int $albumId, int $imageId): Image
    {
        return Image::where('album_id', $albumId)
            ->whereHas('album', fn ($album) => $album->where('user_id', $userId))
            ->lockForUpdate()->findOrFail($imageId);
    }

    public function delete(Image $image): void
    {
        $image->favorites()->delete();
        if (!$image->delete()) {
            throw new RuntimeException('Could not delete the image.');
        }
    }

    public function referencesPath(string $path): bool
    {
        return Image::where('path', $path)->orWhere('path_thumbnail', $path)->exists();
    }

    public function getAllByAlbumId(int $albumId): array
    {
        return Image::withCount('favorites')
            ->where('album_id', $albumId)
            ->latest()->orderByDesc('id')
            ->get()
            ->toArray();
    }
}
