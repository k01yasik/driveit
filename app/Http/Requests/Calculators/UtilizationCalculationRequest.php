<?php

declare(strict_types=1);

namespace App\Http\Requests\Calculators;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Входные данные калькулятора утильсбора. На GET-запрос правила пустые.
 */
class UtilizationCalculationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if (! $this->isMethod('post')) {
            return [];
        }

        return [
            'importer' => ['required', Rule::in(['personal', 'commercial'])],
            'engine' => ['required', Rule::in(['ice', 'ev'])],
            'age' => ['required', Rule::in(['lt3', '3to5', '5to7', 'gt7'])],
            'volume' => ['nullable', 'required_if:engine,ice', 'integer', 'min:1', 'max:10000'],
            'power' => ['required', 'numeric', 'min:1', 'max:5000'],
            'power_unit' => ['required', Rule::in(['hp', 'kw'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'importer' => 'кто ввозит',
            'engine' => 'тип двигателя',
            'age' => 'возраст автомобиля',
            'volume' => 'объём двигателя',
            'power' => 'мощность',
            'power_unit' => 'единица мощности',
        ];
    }
}
