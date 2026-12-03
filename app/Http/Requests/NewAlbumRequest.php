<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NewAlbumRequest extends FormRequest
{
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'alpha_dash', 'max:191']];
    }
}
