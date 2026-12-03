<?php

namespace App\Repositories;

use App\Album;
use App\Repositories\Interfaces\AlbumRepositoryInterface;
use App\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use RuntimeException;

class AlbumRepository implements AlbumRepositoryInterface
{
    public function listForOwner(int $ownerId): Collection
    {
        return Album::where('user_id', $ownerId)->orderBy('id')->get();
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
}
