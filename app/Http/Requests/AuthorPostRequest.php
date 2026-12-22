<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AuthorPostRequest extends FormRequest
{
    public function rules(): array
    {
        $post = $this->route('post');
        $settings = app(\App\Services\SettingsService::class);
        $titleMax = (int) $settings->get('publications.title_max', 120);
        $textMin = (int) $settings->get('publications.text_min', 0);
        $coverRequired = (bool) $settings->get('publications.cover_required', false);
        $scheduled = (bool) $settings->get('publications.scheduled', true);

        return [
            'name' => ['required', 'string', 'max:' . max(10, $titleMax)],
            'caption' => ['required', 'string', 'max:5000'],
            'body' => [
                'required', 'string', 'max:60000',
                function (string $attribute, mixed $value, \Closure $fail) use ($textMin): void {
                    if ($textMin <= 0) {
                        return;
                    }
                    $text = trim((string) preg_replace(
                        '/\s+/u',
                        ' ',
                        html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8')
                    ));
                    if (mb_strlen($text) < $textMin) {
                        $fail('Текст поста должен быть не короче ' . $textMin . ' символов.');
                    }
                },
            ],
            'category' => ['required', 'integer', 'exists:categories,id'],
            'image_path' => [
                $coverRequired ? 'required' : 'nullable', 'string', 'max:2048',
                Rule::when($post === null || $this->input('image_path') !== $post->image_path, 'url:http,https'),
            ],
            'publication' => ['required', Rule::in($scheduled ? ['keep', 'now', 'schedule'] : ['keep', 'now'])],
            'start_location' => ['nullable', 'string', 'max:255'],
            'end_location' => ['nullable', 'string', 'max:255'],
            'distance_km' => ['nullable', 'integer', 'min:0', 'max:20000'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:20000'],
            'region' => ['nullable', 'string', 'max:100'],
            'road_type' => ['nullable', Rule::in(array_keys(\App\PostRoute::ROAD_TYPES))],
            'coordinates' => ['nullable', 'string', 'max:2000'],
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
