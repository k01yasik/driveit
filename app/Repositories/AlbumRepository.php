<?php

namespace App\Repositories;

use App\Album;
use App\Image;
use App\Repositories\Interfaces\AlbumRepositoryInterface;
use App\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use RuntimeException;

class AlbumRepository implements AlbumRepositoryInterface
{
    public function listForOwner(int $ownerId): Collection
    {
        return Album::where('user_id', $ownerId)
            ->whereRaw('LOWER(name) <> ?', [Album::POSTS_NAME])
            ->withCount('images')
            ->addSelect(['last_image_url' => Image::query()
                ->selectRaw('COALESCE(url_thumbnail, url)')
                ->whereColumn('album_id', 'albums.id')
                ->orderByDesc('id')
                ->limit(1)])
            ->orderBy('id')
            ->get();
    }

    public function findByName(int $ownerId, string $name): ?Album
    {
        return Album::where('user_id', $ownerId)->where('name', $name)->orderBy('id')->first();
    }

    public function lockOwner(int $ownerId): void
    {
        User::query()->lockForUpdate()->findOrFail($ownerId, ['id']);
    }

    public function create(int $ownerId, string $name): Album
    {
        $album = new Album(['user_id' => $ownerId, 'name' => $name, 'path' => (string) Str::uuid()]);
        if (!$album->save()) {
            throw new RuntimeException('Could not create the album.');
        }

        return $album;
    }

    public function rename(Album $album, string $name): void
    {
        $album->name = $name;
        if (!$album->save()) {
            throw new RuntimeException('Could not rename the album.');
        }
    }

    public function delete(Album $album): void
    {
        if (!$album->delete()) {
            throw new RuntimeException('Could not delete the album.');
        }
    }

    public function setCover(Album $album, ?string $cover): void
    {
        $album->cover = $cover;
        if (!$album->save()) {
            throw new RuntimeException('Could not update the album cover.');
        }
    }
}
