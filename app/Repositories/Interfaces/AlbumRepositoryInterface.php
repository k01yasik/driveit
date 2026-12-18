<?php

namespace App\Repositories\Interfaces;

use App\Album;
use Illuminate\Database\Eloquent\Collection;

interface AlbumRepositoryInterface
{
    /** @return Collection<int, Album> */
    public function listForOwner(int $ownerId): Collection;

    public function findByName(int $ownerId, string $name): ?Album;

    public function lockOwner(int $ownerId): void;

    public function create(int $ownerId, string $name): Album;

    public function rename(Album $album, string $name): void;

    public function delete(Album $album): void;

    public function setCover(Album $album, ?string $cover): void;
}
