<?php

declare(strict_types=1);

namespace App\Http\Requests\Calculators;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Входные данные калькулятора окупаемости ГБО. На GET-запрос правила пустые.
 */
class GboCalculationRequest extends FormRequest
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
            'petrol_consumption' => ['required', 'numeric', 'min:1', 'max:60'],
            'petrol_price' => ['required', 'numeric', 'min:1', 'max:300'],
            'gas_consumption' => ['required', 'numeric', 'min:1', 'max:80'],
            'gas_price' => ['required', 'numeric', 'min:1', 'max:300'],
            'install_cost' => ['required', 'numeric', 'min:10000', 'max:1000000'],
            'annual_km' => ['required', 'numeric', 'min:1000', 'max:200000'],
            'service' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'years' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'petrol_consumption' => 'расход бензина',
            'petrol_price' => 'цена бензина',
            'gas_consumption' => 'расход газа',
            'gas_price' => 'цена газа',
            'install_cost' => 'стоимость установки ГБО',
            'annual_km' => 'годовой пробег',
            'service' => 'обслуживание ГБО',
            'years' => 'срок владения',
        ];
    }
}
