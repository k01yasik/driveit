<?php

declare(strict_types=1);

namespace App\Http\Requests\Calculators;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Входные данные калькулятора стоимости ТО. На GET-запрос правила пустые.
 */
class ServiceCalculationRequest extends FormRequest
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
            'interval' => ['required', 'numeric', 'min:1000', 'max:50000'],
            'service_cost' => ['required', 'numeric', 'min:1000', 'max:1000000'],
            'annual_km' => ['required', 'numeric', 'min:1000', 'max:200000'],
            'years' => ['required', 'integer', 'min:1', 'max:20'],
            'extra' => ['required', 'numeric', 'min:0', 'max:5000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'interval' => 'интервал ТО',
            'service_cost' => 'стоимость одного ТО',
            'annual_km' => 'годовой пробег',
            'years' => 'срок владения',
            'extra' => 'внеплановый ремонт',
        ];
    }
}
