<?php

namespace App\DTO;

use App\Http\Requests\AvatarImageRequest;
use App\Http\Requests\PostImageUpload;
use Illuminate\Http\UploadedFile;

class ImageUploadDTO
{
    public function __construct(
        public readonly UploadedFile $file,
        public readonly int $userId,
        public readonly ?string $albumName = null,
        public readonly ?array $cropData = null
    ) {}

    public static function fromPostRequest(PostImageUpload $request): self
    {
        return new self(
            file: $request->file('post_upload'),
            userId: $request->user()->id
        );
    }

    public static function fromAvatarRequest(AvatarImageRequest $request): self
    {
        $file = $request->file('avatar_upload');
        $crop = $request->safe()->only(['x', 'y', 'width', 'height']);

        if ($crop === []) {
            [$width, $height] = $file->dimensions();
            $size = min($width, $height);
            $crop = [
                'x' => intdiv($width - $size, 2),
                'y' => intdiv($height - $size, 2),
                'width' => $size,
                'height' => $size,
            ];
        }

        return new self(file: $file, userId: $request->user()->id, cropData: $crop);
    }
}
