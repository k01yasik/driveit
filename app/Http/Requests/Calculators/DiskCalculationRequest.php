<?php

declare(strict_types=1);

namespace App\Http\Requests\Calculators;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Входные данные калькулятора дисков: штатный и новый диск.
 * На GET-запрос правила пустые.
 */
class DiskCalculationRequest extends FormRequest
{
    /** Разболтовка вида «5x114.3», «5х114,3», «5*114.3», «5×114.3». */
    public const PCD_PATTERN = '/^\s*([3-8])\s*[xх×*]\s*(\d{2,3}(?:[.,]\d{1,2})?)\s*$/u';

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

        $rules = [];

        foreach (['stock', 'new'] as $prefix) {
            $rules[$prefix . '_j'] = ['required', 'numeric', 'min:3.5', 'max:14'];
            $rules[$prefix . '_et'] = ['required', 'numeric', 'min:-80', 'max:120'];
            $rules[$prefix . '_d'] = ['required', 'numeric', 'min:12', 'max:24'];
            $rules[$prefix . '_pcd'] = ['required', 'string', 'regex:' . self::PCD_PATTERN];
            $rules[$prefix . '_dia'] = ['required', 'numeric', 'min:40', 'max:130'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'stock_j' => 'ширина штатного диска',
            'stock_et' => 'вылет штатного диска',
            'stock_d' => 'диаметр штатного диска',
            'stock_pcd' => 'разболтовка штатного диска',
            'stock_dia' => 'центральное отверстие штатного диска',
            'new_j' => 'ширина нового диска',
            'new_et' => 'вылет нового диска',
            'new_d' => 'диаметр нового диска',
            'new_pcd' => 'разболтовка нового диска',
            'new_dia' => 'центральное отверстие нового диска',
        ];
    }
}
