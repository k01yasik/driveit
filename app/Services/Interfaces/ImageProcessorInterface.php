<?php

namespace App\Services\Interfaces;

use Illuminate\Http\UploadedFile;

interface ImageProcessorInterface
{
    /** @param array{x: int, y: int, width: int, height: int}|null $crop */
    public function avatarJpeg(UploadedFile $file, ?array $crop): string;

    public function coverJpeg(UploadedFile $file): string;
}
