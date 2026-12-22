<?php

namespace App\Http\Requests;

use App\Enums\EditorAttachmentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BodyImageUpload extends FormRequest
{
    public function rules(): array
    {
        return [
            'upload_image_form_input' => $this->uploadRule(),
            'type' => ['required', Rule::enum(EditorAttachmentType::class)],
        ];
    }

    public function attachmentType(): EditorAttachmentType
    {
        return EditorAttachmentType::from($this->validated('type'));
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
