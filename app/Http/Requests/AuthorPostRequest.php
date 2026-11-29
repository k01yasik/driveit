<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AuthorPostRequest extends FormRequest
{
    public function rules(): array
    {
        $post = $this->route('post');

        return [
            'name' => ['required', 'string', 'max:255'],
            'caption' => ['required', 'string', 'max:5000'],
            'body' => ['required', 'string', 'max:60000'],
            'category' => ['required', 'integer', 'exists:categories,id'],
            'image_path' => [
                'required', 'string', 'max:2048',
                Rule::when($post === null || $this->input('image_path') !== $post->image_path, 'url:http,https'),
            ],
            'publication' => ['required', Rule::in(['keep', 'now', 'schedule'])],
            'publish_at' => [
                'exclude_unless:publication,schedule', 'required',
                'date_format:Y-m-d\TH:i', 'after:now',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'заголовок',
            'caption' => 'анонс',
            'body' => 'текст поста',
            'category' => 'категория',
            'image_path' => 'ссылка на обложку',
            'publication' => 'режим публикации',
            'publish_at' => 'дата и время публикации',
        ];
    }
}
