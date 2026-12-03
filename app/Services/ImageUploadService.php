<?php

namespace App\Services;

use App\Album;
use App\Enums\EditorAttachmentType;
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
            return $this->storeAlbumImage($this->albums->getOrCreatePostAlbum($userId), $file, $type);
        }, 3);
    }

    /** @param array<array-key, UploadedFile> $files */
    public function uploadAlbumPhotos(int $userId, string $albumName, array $files): void
    {
        DB::transaction(function () use ($userId, $albumName, $files): void {
            $album = $this->albums->getForOwner($userId, $albumName);
            foreach ($files as $file) {
                $this->storeAlbumImage($album, $file);
            }
        }, 3);
    }

    private function storeAlbumImage(Album $album, UploadedFile $file, ?EditorAttachmentType $type = null): string
    {
        $directory = "albums/{$album->path}";
        if ($type !== null) {
            $directory .= '/'.$type->value;
        }

        $stored = $this->storage->store($file, $directory);
        $this->images->create($stored + [
            'album_id' => $album->id,
            'name' => $file->getClientOriginalName(),
        ]);

        return $stored['url'];
    }
}
