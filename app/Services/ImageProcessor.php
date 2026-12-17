<?php

namespace App\Services;

use App\Services\Interfaces\ImageProcessorInterface;
use Illuminate\Http\UploadedFile;
use Intervention\Image\Exceptions\DecoderException;
use Intervention\Image\ImageManager;
use InvalidArgumentException;

class ImageProcessor implements ImageProcessorInterface
{
    public function avatarJpeg(UploadedFile $file, ?array $crop): string
    {
        try {
            $image = ImageManager::gd()->read($file);
        } catch (DecoderException $exception) {
            throw new InvalidArgumentException(__('The avatar image could not be decoded.'), previous: $exception);
        }

        if ($crop === null) {
            $image->coverDown(512, 512);
        } else {
            ['x' => $x, 'y' => $y, 'width' => $width, 'height' => $height] = $crop;
            if ($x < 0 || $y < 0 || $width < 1 || $height < 1
                || $width > $image->width() - $x || $height > $image->height() - $y) {
                throw new InvalidArgumentException(__('The crop area must fit inside the avatar image.'));
            }

            $image->crop($width, $height, $x, $y)->scaleDown(width: 512, height: 512);
        }

        return (string) $image->toJpeg(80);
    }

    public function coverJpeg(UploadedFile $file): string
    {
        try {
            $image = ImageManager::gd()->read($file);
        } catch (DecoderException $exception) {
            throw new InvalidArgumentException(__('The cover image could not be decoded.'), previous: $exception);
        }

        $image->coverDown(1600, 400);

        return (string) $image->toJpeg(80);
    }
}
