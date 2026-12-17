<?php

namespace App\Services;

use App\Services\Interfaces\ImageProcessorInterface;
use App\Services\Storage\ImageUploadStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class AvatarUploadService
{
    public function __construct(
        private readonly ImageProcessorInterface $processor,
        private readonly ImageUploadStorage $storage,
        private readonly ProfileService $profiles,
    ) {
    }

    /** @param array{x: int, y: int, width: int, height: int}|null $crop */
    public function uploadCover(int $userId, UploadedFile $file): string
    {
        try {
            $jpeg = $this->processor->coverJpeg($file);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['cover_upload' => $exception->getMessage()]);
        }

        return DB::transaction(function () use ($userId, $jpeg): string {
            $url = $this->storage->storeCover($jpeg, $userId);
            $previous = $this->profiles->replaceCover($userId, $url);
            if ($previous !== null) {
                DB::afterCommit(fn () => $this->storage->discardPreviousCover($previous, $userId));
            }

            return $url;
        }, 3);
    }

    public function upload(int $userId, UploadedFile $file, ?array $crop): string
    {
        try {
            $jpeg = $this->processor->avatarJpeg($file, $crop);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['avatar_upload' => $exception->getMessage()]);
        }

        return DB::transaction(function () use ($userId, $jpeg): string {
            $url = $this->storage->storeAvatar($jpeg, $userId);
            $previous = $this->profiles->replaceAvatar($userId, $url);
            if ($previous !== null) {
                DB::afterCommit(fn () => $this->storage->discardPreviousAvatar($previous, $userId));
            }

            return $url;
        }, 3);
    }
}
