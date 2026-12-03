<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AlbumImageUploadRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'album_name' => 'required|string',
            'images_upload' => 'required|array|min:1',
            'images_upload.*' => 'required|image|mimes:jpeg,png|max:5000',
        ];
    }
}
