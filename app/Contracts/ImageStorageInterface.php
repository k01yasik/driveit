<?php

namespace App\Contracts;

use Illuminate\Http\UploadedFile;

interface ImageStorageInterface
{
    public function store(UploadedFile $file, string $directory): string;

    public function storeAvatar(string $imageData, int $userId): string;

    public function storeCover(string $imageData, int $userId): string;

    public function getUrl(string $path): string;

    public function getOwnedAvatarPath(string $url, int $userId): ?string;

    public function getOwnedCoverPath(string $url, int $userId): ?string;

    public function delete(string $path): bool;
}
