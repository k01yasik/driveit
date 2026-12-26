<?php

declare(strict_types=1);

namespace App\Http\Requests\Calculators;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Входные данные шинного калькулятора: штатный и новый размеры шин.
 * На GET-запрос правила пустые.
 */
class TireCalculationRequest extends FormRequest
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
            'stock_width' => ['required', 'numeric', 'min:100', 'max:400'],
            'stock_aspect' => ['required', 'numeric', 'min:20', 'max:100'],
            'stock_diameter' => ['required', 'numeric', 'min:12', 'max:24'],
            'new_width' => ['required', 'numeric', 'min:100', 'max:400'],
            'new_aspect' => ['required', 'numeric', 'min:20', 'max:100'],
            'new_diameter' => ['required', 'numeric', 'min:12', 'max:24'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'stock_width' => 'ширина штатной шины',
            'stock_aspect' => 'профиль штатной шины',
            'stock_diameter' => 'диаметр штатного диска',
            'new_width' => 'ширина новой шины',
            'new_aspect' => 'профиль новой шины',
            'new_diameter' => 'диаметр нового диска',
        ];
    }
}
