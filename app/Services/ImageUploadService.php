<?php

namespace App\Services;

use App\Album;
use App\Enums\EditorAttachmentType;
use App\Image;
use App\Repositories\Interfaces\ImageRepositoryInterface;
use App\Services\Storage\ImageUploadStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ImageUploadService
{
    public function __construct(
        private readonly AlbumService $albums,
        private readonly ImageRepositoryInterface $images,
        private readonly ImageUploadStorage $storage,
    ) {
    }

    /** @return array{url: string, path: string} */
    public function uploadCover(UploadedFile $file): array
    {
        return $this->storage->store($file, 'posts');
    }

    public function uploadEditorAttachment(int $userId, EditorAttachmentType $type, UploadedFile $file): string
    {
        return DB::transaction(function () use ($userId, $type, $file): string {
            return $this->storeAlbumImage($this->albums->getOrCreatePostAlbum($userId), $file, $type)->url;
        }, 3);
    }

    /**
     * @param array<array-key, UploadedFile> $files
     * @return list<Image>
     */
    public function uploadAlbumPhotos(int $userId, string $albumName, array $files): array
    {
        $limit = 20;
        try {
            $limit = max(1, (int) app(\App\Services\SettingsService::class)->get('publications.photos_limit', 20));
        } catch (\Throwable) {
            $limit = 20;
        }

        return DB::transaction(function () use ($userId, $albumName, $files, $limit): array {
            $album = $this->albums->getForOwner($userId, $albumName);
            $existing = Image::query()->where('album_id', $album->id)->count();
            if ($existing + count($files) > $limit) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'images_upload' => 'Превышен лимит фотографий в альбоме: ' . $limit . '.',
                ]);
            }
            $created = [];
            foreach ($files as $file) {
                $created[] = $this->storeAlbumImage($album, $file);
            }

            return $created;
        }, 3);
    }

    private function storeAlbumImage(Album $album, UploadedFile $file, ?EditorAttachmentType $type = null): Image
    {
        $directory = "albums/{$album->path}";
        if ($type !== null) {
            $directory .= '/'.$type->value;
        }

        $stored = $this->storage->store($file, $directory);

        return $this->images->create($stored + [
            'album_id' => $album->id,
            'name' => $file->getClientOriginalName(),
        ]);
    }
}
