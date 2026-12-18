<?php

namespace App\Services;

use App\Album;
use App\Exceptions\AlbumNotFoundException;
use App\Repositories\Interfaces\AlbumRepositoryInterface;
use App\Repositories\Interfaces\ImageRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AlbumService
{
    public function __construct(
        private readonly AlbumRepositoryInterface $albums,
        private readonly ImageRepositoryInterface $images,
        private readonly ImageService $imageService
    ) {
    }

    /** @return Collection<int, Album> */
    public function listForOwner(int $ownerId): Collection
    {
        return $this->albums->listForOwner($ownerId);
    }

    public function getForOwner(int $ownerId, string $name): Album
    {
        $album = $this->albums->findByName($ownerId, $name) ?? throw new AlbumNotFoundException('Album not found');
        abort_if($album->isPostAlbum(), 404);

        return $album;
    }

    public function getEditableAlbum(int $ownerId, string $name): Album
    {
        $album = $this->getForOwner($ownerId, $name);
        abort_if($album->isPostAlbum(), 403);

        return $album;
    }

    public function createAlbum(int $ownerId, string $name): Album
    {
        return DB::transaction(function () use ($ownerId, $name): Album {
            $this->albums->lockOwner($ownerId);
            $this->validateName($ownerId, $name);

            return $this->albums->create($ownerId, $name);
        }, 3);
    }

    public function renameAlbum(int $ownerId, string $currentName, string $name): void
    {
        DB::transaction(function () use ($ownerId, $currentName, $name): void {
            $this->albums->lockOwner($ownerId);
            $album = $this->getEditableAlbum($ownerId, $currentName);
            if ($album->name === $name) {
                return;
            }

            $this->validateName($ownerId, $name, $album);
            $this->albums->rename($album, $name);
        }, 3);
    }

    public function deleteAlbum(int $ownerId, string $name): void
    {
        DB::transaction(function () use ($ownerId, $name): void {
            $this->albums->lockOwner($ownerId);
            $album = $this->getForOwner($ownerId, $name);
            $paths = [];
            foreach ($album->images()->get() as $image) {
                $paths[] = $image->path;
                $paths[] = $image->path_thumbnail;
                $this->images->delete($image);
            }
            $this->albums->delete($album);

            DB::afterCommit(fn () => $this->imageService->discardFiles(
                array_values(array_filter($paths)),
                preserveReferences: true
            ));
        }, 3);
    }

    public function setCover(int $ownerId, string $name, int $imageId): string
    {
        return DB::transaction(function () use ($ownerId, $name, $imageId): string {
            $this->albums->lockOwner($ownerId);
            $album = $this->getForOwner($ownerId, $name);
            $image = $album->images()->whereKey($imageId)->first();
            if ($image === null) {
                throw ValidationException::withMessages(['image_id' => __('Photo not found in this album.')]);
            }

            $cover = $image->url_thumbnail ?: $image->url;
            $this->albums->setCover($album, $cover);

            return $cover;
        }, 3);
    }

    public function getOrCreatePostAlbum(int $ownerId): Album
    {
        return DB::transaction(function () use ($ownerId): Album {
            $this->albums->lockOwner($ownerId);

            return $this->albums->findByName($ownerId, Album::POSTS_NAME)
                ?? $this->albums->create($ownerId, Album::POSTS_NAME);
        }, 3);
    }

    private function validateName(int $ownerId, string $name, ?Album $current = null): void
    {
        if (in_array(strtolower($name), ['create', Album::POSTS_NAME], true)) {
            throw ValidationException::withMessages(['name' => __('This album name is reserved.')]);
        }

        $existing = $this->albums->findByName($ownerId, $name);
        if ($existing !== null && !$existing->is($current)) {
            throw ValidationException::withMessages(['name' => __('An album with this name already exists.')]);
        }
    }
}
