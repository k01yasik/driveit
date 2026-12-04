<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MessageRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'friend_id' => 'required|integer|exists:users,id',
            'message' => 'required|string|max:5000',
        ];
    }
}
