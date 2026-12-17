<?php

namespace App\Services\Storage;

use App\Contracts\ImageStorageInterface;
use App\Services\ImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class ImageUploadStorage
{
    public function __construct(
        private readonly ImageStorageInterface $storage,
        private readonly ImageService $images,
    ) {
    }

    /** @return array{url: string, path: string} */
    public function store(UploadedFile $file, string $directory): array
    {
        return $this->publish($this->storage->store($file, $directory));
    }

    public function storeAvatar(string $jpeg, int $userId): string
    {
        return $this->publish($this->storage->storeAvatar($jpeg, $userId))['url'];
    }

    public function discardPreviousAvatar(string $url, int $userId): void
    {
        try {
            $path = $this->storage->getOwnedAvatarPath($url, $userId);
            if ($path !== null) {
                $this->images->discardFiles([$path], preserveReferences: true);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function storeCover(string $jpeg, int $userId): string
    {
        return $this->publish($this->storage->storeCover($jpeg, $userId))['url'];
    }

    public function discardPreviousCover(string $url, int $userId): void
    {
        try {
            $path = $this->storage->getOwnedCoverPath($url, $userId);
            if ($path !== null) {
                $this->images->discardFiles([$path], preserveReferences: true);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /** @return array{url: string, path: string} */
    private function publish(string $path): array
    {
        try {
            $url = $this->storage->getUrl($path);
            if (DB::transactionLevel() > 0) {
                DB::afterRollBack(fn () => $this->images->discardFiles([$path]));
            }

            return ['url' => $url, 'path' => $path];
        } catch (Throwable $exception) {
            $this->images->discardFiles([$path]);
            throw $exception;
        }
    }
}
