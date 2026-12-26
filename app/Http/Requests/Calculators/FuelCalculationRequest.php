<?php

declare(strict_types=1);

namespace App\Http\Requests\Calculators;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Входные данные калькулятора расхода топлива: два режима — «поездка» (trip) и
 * «фактический расход по заправке» (actual). На GET-запрос правила пустые.
 */
class FuelCalculationRequest extends FormRequest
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

        $mode = (string) $this->input('mode', 'trip');
        $rules = ['mode' => ['required', 'string', 'in:trip,actual']];

        if ($mode === 'actual') {
            return $rules + [
                'actual_distance' => ['required', 'numeric', 'min:1', 'max:100000'],
                'actual_liters' => ['required', 'numeric', 'min:0.1', 'max:1000'],
                'actual_price' => ['required', 'numeric', 'min:1', 'max:1000'],
            ];
        }

        if ($mode === 'trip') {
            return $rules + [
                'trip_consumption' => ['required', 'numeric', 'min:0.1', 'max:100'],
                'trip_price' => ['required', 'numeric', 'min:1', 'max:1000'],
                'trip_distance' => ['required', 'numeric', 'min:1', 'max:100000'],
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'mode' => 'режим расчёта',
            'trip_consumption' => 'расход топлива',
            'trip_price' => 'цена топлива',
            'trip_distance' => 'расстояние',
            'actual_distance' => 'пройденный путь',
            'actual_liters' => 'объём залитого топлива',
            'actual_price' => 'цена топлива',
        ];
    }
}
