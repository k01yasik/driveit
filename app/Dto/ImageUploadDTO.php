<?php

namespace App\DTO;

use App\Http\Requests\AvatarImageRequest;
use Illuminate\Http\UploadedFile;

class ImageUploadDTO
{
    /** @param array{x: int, y: int, width: int, height: int}|null $cropData */
    public function __construct(
        public readonly UploadedFile $file,
        public readonly int $userId,
        public readonly ?array $cropData = null
    ) {}

    public static function fromAvatarRequest(AvatarImageRequest $request): self
    {
        $crop = $request->safe()->only(['x', 'y', 'width', 'height']);

        return new self(
            file: $request->file('avatar_upload'),
            userId: $request->user()->id,
            cropData: $crop === [] ? null : array_map('intval', $crop)
        );
    }
}
