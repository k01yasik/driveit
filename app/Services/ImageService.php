<?php

namespace App\Services;

use App\Contracts\ImageStorageInterface;
use App\Repositories\Interfaces\ImageRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ImageService
{
    public function __construct(
        private readonly ImageRepositoryInterface $imageRepository,
        private readonly ImageStorageInterface $storage
    ) {
    }

    public function getAlbumImages(int $albumId, ?int $viewerId = null): array
    {
        return $this->imageRepository->getAllByAlbumId($albumId, $viewerId);
    }

    public function deleteImage(int $userId, int $albumId, int $imageId): void
    {
        DB::transaction(function () use ($userId, $albumId, $imageId): void {
            $image = $this->imageRepository->findOwnedForUpdate($userId, $albumId, $imageId);
            $this->imageRepository->delete($image);

            DB::afterCommit(fn () => $this->discardFiles(
                array_filter([$image->path, $image->path_thumbnail]),
                preserveReferences: true
            ));
        }, 3);
    }

    /** @param list<string> $paths */
    public function discardFiles(array $paths, bool $preserveReferences = false): void
    {
        foreach (array_unique($paths) as $path) {
            try {
                if ($preserveReferences && $this->imageRepository->referencesPath($path)) {
                    continue;
                }

                if (!$this->storage->delete($path)) {
                    Log::warning('Could not remove an image file.', ['path' => $path]);
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
