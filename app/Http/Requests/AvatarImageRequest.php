<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AvatarImageRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'avatar_upload' => 'required|image|max:5000',
            'x' => 'required_with:y,width,height|integer|min:0',
            'y' => 'required_with:x,width,height|integer|min:0',
            'width' => 'required_with:x,y,height|integer|min:1',
            'height' => 'required_with:x,y,width|integer|min:1',
        ];
    }

    /** @return array{x: int, y: int, width: int, height: int}|null */
    public function crop(): ?array
    {
        $crop = $this->safe()->only(['x', 'y', 'width', 'height']);

        return $crop === [] ? null : array_map('intval', $crop);
    }
}
