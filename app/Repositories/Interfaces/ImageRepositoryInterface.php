<?php

namespace App\Repositories\Interfaces;

use App\Image;

interface ImageRepositoryInterface
{
    public function create(array $imageData): Image;

    public function findOwnedForUpdate(int $userId, int $albumId, int $imageId): Image;

    public function delete(Image $image): void;

    public function referencesPath(string $path): bool;

    public function getAllByAlbumId(int $albumId, ?int $viewerId = null): array;
}
