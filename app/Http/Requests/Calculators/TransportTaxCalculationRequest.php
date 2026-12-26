<?php

declare(strict_types=1);

namespace App\Http\Requests\Calculators;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Входные данные калькулятора транспортного налога. На GET-запрос правила пустые.
 */
class TransportTaxCalculationRequest extends FormRequest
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

        $codes = array_column(config('calculators.transport-tax.regions'), 'code');

        return [
            'region' => ['required', 'string', 'in:' . implode(',', $codes)],
            'power' => ['required', 'numeric', 'min:1', 'max:2000'],
            'months' => ['required', 'integer', 'min:1', 'max:12'],
            'multiplier' => ['required', 'numeric', 'in:1,3'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'region' => 'регион',
            'power' => 'мощность',
            'months' => 'число месяцев владения',
            'multiplier' => 'повышающий коэффициент',
        ];
    }
}
