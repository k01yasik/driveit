<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchRequest extends FormRequest
{
    public const MIN_LENGTH = 2;

    public const MAX_LENGTH = 100;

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
            'search' => ['required', 'string', 'min:' . self::MIN_LENGTH, 'max:' . self::MAX_LENGTH],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
