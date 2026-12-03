<?php

namespace App\Services;

use App\Album;
use App\Contracts\ImageStorageInterface;
use App\DTO\ImageUploadDTO;
use App\Exceptions\AlbumNotFoundException;
use App\Repositories\Interfaces\AlbumRepositoryInterface;
use App\Repositories\Interfaces\ImageRepositoryInterface;
use App\Services\Interfaces\ImageProcessorInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

class ImageUploadService
{
    public function __construct(
        private readonly AlbumRepositoryInterface $albumRepository,
        private readonly ImageRepositoryInterface $imageRepository,
        private readonly ImageStorageInterface $storage,
        private readonly ImageProcessorInterface $imageProcessor,
        private readonly ImageService $imageService,
        private readonly ProfileService $profileService
    ) {
    }

    public function handlePostImageUpload(UploadedFile $file): array
    {
        $path = $this->storage->store($file, 'posts');

        try {
            return ['url' => $this->storage->getUrl($path), 'path' => $path];
        } catch (Throwable $exception) {
            $this->imageService->discardFiles([$path]);
            throw $exception;
        }
    }

    public function handleBodyImageUpload(int $userId, string $type, UploadedFile $file): string
    {
        return $this->uploadAlbumFiles(
            fn () => $this->albumRepository->getOrCreatePostAlbum($userId),
            [$file],
            '/'.$type
        )[0];
    }

    public function handleAlbumImageUpload(int $userId, string $albumName, array $files): void
    {
        $this->uploadAlbumFiles(
            fn () => $this->albumRepository->getUserAlbumByName($albumName, $userId)
                ?? throw new AlbumNotFoundException('Album not found'),
            $files
        );
    }

    public function handleAvatarUpload(ImageUploadDTO $dto): string
    {
        try {
            $jpeg = $this->imageProcessor->avatarJpeg($dto->file, $dto->cropData);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['avatar_upload' => $exception->getMessage()]);
        }

        return DB::transaction(function () use ($dto, $jpeg): string {
            $path = $this->storage->storeAvatar($jpeg, $dto->userId);
            DB::afterRollBack(fn () => $this->imageService->discardFiles([$path]));
            $url = $this->storage->getUrl($path);
            $previous = $this->profileService->replaceAvatar($dto->userId, $url);

            DB::afterCommit(function () use ($previous, $dto): void {
                try {
                    $path = $this->storage->getOwnedAvatarPath($previous, $dto->userId);
                    if ($path !== null) {
                        $this->imageService->discardFiles([$path], preserveReferences: true);
                    }
                } catch (Throwable $exception) {
                    report($exception);
                }
            });

            return $url;
        }, 3);
    }

    /**
     * @param callable(): Album $resolveAlbum
     * @param list<UploadedFile> $files
     * @return list<string>
     */
    private function uploadAlbumFiles(callable $resolveAlbum, array $files, string $suffix = ''): array
    {
        return DB::transaction(function () use ($resolveAlbum, $files, $suffix): array {
            $album = $resolveAlbum();
            $urls = [];

            foreach ($files as $file) {
                $path = $this->storage->store($file, "albums/{$album->path}{$suffix}");
                DB::afterRollBack(fn () => $this->imageService->discardFiles([$path]));
                $url = $this->storage->getUrl($path);
                $this->imageRepository->create([
                    'album_id' => $album->id,
                    'url' => $url,
                    'path' => $path,
                    'name' => $file->getClientOriginalName(),
                ]);
                $urls[] = $url;
            }

            return $urls;
        }, 3);
    }
}
