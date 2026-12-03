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
            'upload_image_form_input' => 'required|image|mimes:jpeg,png|max:5000',
            'type' => ['required', Rule::enum(EditorAttachmentType::class)],
        ];
    }

    public function attachmentType(): EditorAttachmentType
    {
        return EditorAttachmentType::from($this->validated('type'));
    }
}
