<?php

declare(strict_types=1);

namespace App\Http\Requests\Calculators;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Входные данные калькулятора лизинга. На GET-запрос правила пустые.
 */
class LeaseCalculationRequest extends FormRequest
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
            'price' => ['required', 'numeric', 'min:50000', 'max:100000000'],
            'advance' => ['required', 'numeric', 'min:0', 'max:90'],
            'term' => ['required', 'integer', 'min:6', 'max:120'],
            'rate' => ['required', 'numeric', 'min:0', 'max:60'],
            'buyout' => ['required', 'numeric', 'min:0', 'max:60'],
            'compare_rate' => ['nullable', 'numeric', 'min:0', 'max:60'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->isMethod('post')) {
                    return;
                }

                $advance = (float) $this->input('advance', 0);
                $buyout = (float) $this->input('buyout', 0);

                if ($advance + $buyout > 100) {
                    $validator->errors()->add(
                        'buyout',
                        'Аванс и выкуп в сумме не могут превышать стоимость автомобиля.'
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'price' => 'стоимость автомобиля',
            'advance' => 'аванс',
            'term' => 'срок договора',
            'rate' => 'ставка финансирования',
            'buyout' => 'выкупная стоимость',
            'compare_rate' => 'ставка автокредита для сравнения',
        ];
    }
}
