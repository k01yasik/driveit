<?php

namespace App\Services\Storage;

use App\Contracts\ImageStorageInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LocalImageStorage implements ImageStorageInterface
{
    public function store(UploadedFile $file, string $directory): string
    {
        $extension = $file->guessExtension();
        $name = Str::random(40).($extension === null ? '' : '.'.$extension);

        $compress = true;
        try {
            $compress = (bool) app(\App\Services\SettingsService::class)->get('publications.compress', true);
        } catch (\Throwable) {
            $compress = true;
        }

        if ($compress && in_array(strtolower((string) $extension), ['jpg', 'jpeg', 'png', 'webp'], true)) {
            try {
                $image = \Intervention\Image\ImageManager::gd()->read($file);
                $encoded = match (strtolower((string) $extension)) {
                    'png' => (string) $image->toPng(compression: 9),
                    'webp' => (string) $image->toWebp(80),
                    default => (string) $image->toJpeg(80),
                };
                if (Storage::disk('public')->put($directory.'/'.$name, $encoded)) {
                    return $directory.'/'.$name;
                }
            } catch (\Throwable) {
                // Не удалось пережать — сохраняем исходный файл.
            }
        }

        $path = Storage::disk('public')->putFileAs($directory, $file, $name);
        if ($path === false) {
            throw new \RuntimeException('Could not store the image.');
        }

        return $path;
    }

    public function storeAvatar(string $imageData, int $userId): string
    {
        $path = 'avatars/'.$userId.'/'.Str::uuid().'.jpg';
        if (!Storage::disk('public')->put($path, $imageData)) {
            throw new \RuntimeException('Could not store the avatar.');
        }

        return $path;
    }

    public function storeCover(string $imageData, int $userId): string
    {
        $path = 'covers/'.$userId.'/'.Str::uuid().'.jpg';
        if (!Storage::disk('public')->put($path, $imageData)) {
            throw new \RuntimeException('Could not store the cover.');
        }

        return $path;
    }

    public function getOwnedCoverPath(string $url, int $userId): ?string
    {
        $url = explode('?', $url, 2)[0];
        $path = parse_url($url, PHP_URL_PATH);
        if (!is_string($path) || !preg_match("~(?:^|/)(covers/{$userId}(?:/[a-f0-9-]{36})?\\.jpg)$~D", $path, $matches)) {
            return null;
        }

        return $this->getUrl($matches[1]) === $url ? $matches[1] : null;
    }

    public function getOwnedAvatarPath(string $url, int $userId): ?string
    {
        $url = explode('?', $url, 2)[0];
        $path = parse_url($url, PHP_URL_PATH);
        if (!is_string($path) || !preg_match("~(?:^|/)(avatars/{$userId}(?:/[a-f0-9-]{36})?\\.jpg)$~D", $path, $matches)) {
            return null;
        }

        // Match the disk URL as well, so external avatars with similar paths are ignored.
        return $this->getUrl($matches[1]) === $url ? $matches[1] : null;
    }

    public function delete(string $path): bool
    {
        return Storage::disk('public')->delete($path);
    }

    public function getUrl(string $path): string
    {
        return Storage::disk('public')->url($path);
    }
}
