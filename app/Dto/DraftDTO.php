<?php

namespace App\DTO;

class DraftDTO
{
    public function __construct(
        private string $slug,
        private ?string $title,
        private ?string $description,
        private ?string $name,
        private ?string $caption,
        private ?string $body,
        private ?string $image
    ) {}

    public function toArray(): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description,
            'name' => $this->name,
            'caption' => $this->caption,
            'body' => $this->body,
            'image_path' => $this->image,
        ];
    }
}
