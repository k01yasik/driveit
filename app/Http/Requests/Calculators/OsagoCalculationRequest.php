<?php

declare(strict_types=1);

namespace App\Http\Requests\Calculators;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Входные данные калькулятора ОСАГО. На GET-запрос правила пустые.
 */
class OsagoCalculationRequest extends FormRequest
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

        $territories = [];
        foreach ((array) config('calculators.osago.territories') as $ri => $region) {
            foreach ($region['territories'] as $ti => $territory) {
                $territories[] = $ri . ':' . $ti;
            }
        }

        $kbmClasses = array_map('strval', array_keys((array) config('calculators.osago.kbm')));

        return [
            'territory' => ['required', 'string', 'in:' . implode(',', $territories)],
            'kbm_class' => ['required', 'string', 'in:' . implode(',', $kbmClasses)],
            'restricted' => ['required', 'boolean'],
            'age_band' => ['nullable', 'required_if:restricted,1', 'integer', 'min:0', 'max:7'],
            'exp_band' => ['nullable', 'required_if:restricted,1', 'integer', 'min:0', 'max:7'],
            'power' => ['required', 'numeric', 'min:1', 'max:2000'],
            'season' => ['nullable', 'integer', 'in:3,4,5,6,7,8,9,12'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'territory' => 'территория',
            'kbm_class' => 'класс КБМ',
            'restricted' => 'ограничение числа водителей',
            'age_band' => 'возраст водителя',
            'exp_band' => 'стаж вождения',
            'power' => 'мощность',
            'season' => 'сезонное использование',
        ];
    }
}
