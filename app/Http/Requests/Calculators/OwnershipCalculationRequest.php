<?php

declare(strict_types=1);

namespace App\Http\Requests\Calculators;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Входные данные калькулятора стоимости владения автомобилем.
 * На GET-запрос правила пустые.
 */
class OwnershipCalculationRequest extends FormRequest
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
            'price' => ['required', 'numeric', 'min:100000', 'max:100000000'],
            'years' => ['required', 'integer', 'min:1', 'max:20'],
            'annual_km' => ['required', 'numeric', 'min:1000', 'max:200000'],
            'consumption' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'fuel_price' => ['required', 'numeric', 'min:1', 'max:1000'],
            'residual' => ['required', 'numeric', 'min:0', 'max:100'],
            'insurance' => ['required', 'numeric', 'min:0', 'max:5000000'],
            'service' => ['required', 'numeric', 'min:0', 'max:5000000'],
            'other' => ['required', 'numeric', 'min:0', 'max:5000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'price' => 'цена автомобиля',
            'years' => 'срок владения',
            'annual_km' => 'годовой пробег',
            'consumption' => 'расход топлива',
            'fuel_price' => 'цена топлива',
            'residual' => 'остаточная стоимость',
            'insurance' => 'страховка',
            'service' => 'ТО и ремонт',
            'other' => 'прочие расходы',
        ];
    }
}
