<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PostImageUpload extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'post_upload' => $this->uploadRule(),
        ];
    }

    private function uploadRule(): string
    {
        $settings = app(\App\Services\SettingsService::class);
        $formats = (array) $settings->get('publications.formats', ['jpeg', 'png', 'webp']);
        $mimes = [];
        foreach ($formats as $format) {
            $mimes[] = $format === 'jpeg' ? 'jpeg,jpg' : $format;
        }
        $maxKb = max(1, (int) $settings->get('publications.file_size', 10)) * 1024;

        return 'required|image|mimes:' . implode(',', $mimes) . '|max:' . $maxKb;
    }
}
