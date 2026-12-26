<?php

declare(strict_types=1);

namespace App\Http\Requests\Calculators;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Входные данные калькулятора растаможки. На GET-запрос правила пустые:
 * форма открывается без валидации, проверяются только отправленные данные.
 */
class CustomsCalculationRequest extends FormRequest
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
            'engine' => ['required', Rule::in(['petrol', 'diesel', 'ev'])],
            'age' => ['required', Rule::in(['lt3', '3to5', '5to7', 'gt7'])],
            'volume' => ['nullable', 'required_if:engine,petrol,diesel', 'integer', 'min:1', 'max:10000'],
            'power' => ['required', 'numeric', 'min:1', 'max:5000'],
            'power_unit' => ['required', Rule::in(['hp', 'kw'])],
            'price' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'currency' => ['required', Rule::in(['RUB', 'EUR', 'USD', 'CNY'])],
            'rate' => ['nullable', 'required_unless:currency,RUB', 'numeric', 'min:0.0001', 'max:100000'],
            'eur_rate' => ['nullable', 'required_unless:currency,EUR', 'numeric', 'min:0.0001', 'max:100000'],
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
            'price' => 'стоимость автомобиля',
            'currency' => 'валюта',
            'rate' => 'курс валюты',
            'eur_rate' => 'курс евро',
        ];
    }
}
