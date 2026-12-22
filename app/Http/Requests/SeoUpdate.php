<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SeoUpdate extends FormRequest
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
            'title' => 'required|string|max:191',
            'description' => 'required|string|max:191',
            'is_indexable' => 'nullable|boolean',
            'is_followable' => 'nullable|boolean',
        ];
    }
}
