<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Calculators;

use App\DTO\Calculators\CustomsInput;
use App\Services\Calculators\CustomsCalculator;
use App\Services\Calculators\UtilizationFeeCalculator;
use Tests\TestCase;

/**
 * Таможенные платежи при ввозе легкового автомобиля:
 * пошлина (Решение Совета ЕЭК № 107 для личного пользования / ЕТТ ЕАЭС для коммерческого ввоза),
 * акциз (ст. 193 НК РФ), НДС, сбор за таможенные операции (ПП РФ № 1637 в ред. № 1638)
 * и утилизационный сбор.
 */
class CustomsCalculatorTest extends TestCase
{
    private function calculator(): CustomsCalculator
    {
        return new CustomsCalculator(new UtilizationFeeCalculator());
    }

    private function input(array $overrides = []): CustomsInput
    {
        return new CustomsInput(...array_merge([
            'importer' => CustomsInput::IMPORTER_PERSONAL,
            'engine' => CustomsInput::ENGINE_PETROL,
            'age' => CustomsInput::AGE_3_TO_5,
            'volumeCc' => 2000,
            'powerKw' => 110.33,
            'powerHp' => 150.0,
            'priceRub' => 1800000.0,
            'priceEur' => 20000.0,
            'eurRate' => 90.0,
        ], $overrides));
    }

    public function test_personal_petrol_car_three_to_five_years_pays_single_rate_duty(): void
    {
        $result = $this->calculator()->calculate($this->input(), 2026);

        $this->assertSame(486000, $result->dutyRub);
        $this->assertSame('2,7 € за 1 см³ рабочего объёма', $result->dutyNote);
        $this->assertSame(0, $result->exciseRub);
        $this->assertSame(0, $result->vatRub);
        $this->assertSame(13541, $result->feeRub);
        $this->assertSame(5200, $result->utilization->amount);
        $this->assertSame(504741, $result->totalRub);
        $this->assertSame(2304741, $result->totalWithCarRub);
    }

    public function test_personal_new_car_uses_percentage_but_not_less_than_minimum_per_cc(): void
    {
        // 10 000 €: 48% = 4 800 €, минимум 3,5 €/см³ × 1500 = 5 250 € — начисляется минимум.
        $byMinimum = $this->calculator()->calculate($this->input([
            'age' => CustomsInput::AGE_LT3,
            'volumeCc' => 1500,
            'priceRub' => 900000.0,
            'priceEur' => 10000.0,
        ]), 2026);

        $this->assertSame(472500, $byMinimum->dutyRub);
        $this->assertStringContainsString('48% стоимости, но не менее 3,5 €/см³', $byMinimum->dutyNote);
        $this->assertStringContainsString('минимум за см³', $byMinimum->dutyNote);
        $this->assertSame(4924, $byMinimum->feeRub);
        $this->assertSame(3400, $byMinimum->utilization->amount);
        $this->assertSame(480824, $byMinimum->totalRub);

        // 5 000 €: 54% = 2 700 € против минимума 2,5 €/см³ × 1000 = 2 500 € — начисляется процент.
        $byPercent = $this->calculator()->calculate($this->input([
            'age' => CustomsInput::AGE_LT3,
            'volumeCc' => 1000,
            'powerKw' => 73.55,
            'powerHp' => 100.0,
            'priceRub' => 450000.0,
            'priceEur' => 5000.0,
        ]), 2026);

        $this->assertSame(243000, $byPercent->dutyRub);
        $this->assertStringContainsString('54% стоимости, но не менее 2,5 €/см³', $byPercent->dutyNote);
        $this->assertStringContainsString('процент от стоимости', $byPercent->dutyNote);
        $this->assertSame(2462, $byPercent->feeRub);
        $this->assertSame(248862, $byPercent->totalRub);
    }

    public function test_personal_car_older_than_five_years_uses_higher_per_cc_rate(): void
    {
        // 2500 см³ (свыше 2300, но не более 3000) — 5 €/см³.
        $result = $this->calculator()->calculate($this->input([
            'age' => CustomsInput::AGE_GT7,
            'volumeCc' => 2500,
            'priceRub' => 1350000.0,
            'priceEur' => 15000.0,
        ]), 2026);

        $this->assertSame(1125000, $result->dutyRub);
        $this->assertSame('5 € за 1 см³ рабочего объёма', $result->dutyNote);
        $this->assertSame(13541, $result->feeRub);
        $this->assertSame(5200, $result->utilization->amount);
        $this->assertSame(1143741, $result->totalRub);
    }

    public function test_personal_electric_car_pays_duty_excise_vat_and_utilization(): void
    {
        // 2 500 000 ₽, 30-минутная мощность 70 кВт (93,33 л. с. по НК: кВт / 0,75).
        $result = $this->calculator()->calculate(new CustomsInput(
            importer: CustomsInput::IMPORTER_PERSONAL,
            engine: CustomsInput::ENGINE_EV,
            age: CustomsInput::AGE_LT3,
            volumeCc: 0,
            powerKw: 70.0,
            powerHp: 93.33,
            priceRub: 2500000.0,
            priceEur: 27777.78,
            eurRate: 90.0,
        ), 2026);

        $this->assertSame(375000, $result->dutyRub);
        $this->assertSame('15% таможенной стоимости', $result->dutyNote);
        $this->assertSame(64, $result->exciseRate);
        $this->assertSame(5973, $result->exciseRub);
        $this->assertSame(22, $result->vatRate);
        $this->assertSame(633814, $result->vatRub);
        $this->assertSame(13541, $result->feeRub);
        $this->assertSame(991200, $result->utilization->amount);
        $this->assertSame(2019528, $result->totalRub);
    }

    public function test_commercial_new_petrol_car_pays_15_percent_duty_excise_and_vat(): void
    {
        $result = $this->calculator()->calculate($this->input([
            'importer' => CustomsInput::IMPORTER_COMMERCIAL,
            'age' => CustomsInput::AGE_LT3,
            'volumeCc' => 1500,
            'priceRub' => 2000000.0,
            'priceEur' => 22222.22,
        ]), 2026);

        $this->assertSame(300000, $result->dutyRub);
        $this->assertSame('15% таможенной стоимости', $result->dutyNote);
        $this->assertSame(9600, $result->exciseRub);
        $this->assertSame(508112, $result->vatRub);
        $this->assertSame(13541, $result->feeRub);
        $this->assertSame(800800, $result->utilization->amount);
        $this->assertSame(1632053, $result->totalRub);
    }

    public function test_commercial_used_petrol_car_pays_20_percent_not_less_than_minimum(): void
    {
        $result = $this->calculator()->calculate($this->input([
            'importer' => CustomsInput::IMPORTER_COMMERCIAL,
            'age' => CustomsInput::AGE_3_TO_5,
            'volumeCc' => 2000,
            'powerKw' => 183.84,
            'powerHp' => 250.0,
            'priceRub' => 2000000.0,
            'priceEur' => 22222.22,
        ]), 2026);

        $this->assertSame(400000, $result->dutyRub);
        $this->assertStringContainsString('20% стоимости, но не менее 0,44 €/см³', $result->dutyNote);
        $this->assertSame(1004, $result->exciseRate);
        $this->assertSame(251000, $result->exciseRub);
        $this->assertSame(583220, $result->vatRub);
        $this->assertSame(1677600, $result->utilization->amount);
        $this->assertSame(2925361, $result->totalRub);
    }

    public function test_commercial_petrol_car_older_than_seven_years_pays_fixed_per_cc_duty(): void
    {
        $result = $this->calculator()->calculate($this->input([
            'importer' => CustomsInput::IMPORTER_COMMERCIAL,
            'age' => CustomsInput::AGE_GT7,
            'volumeCc' => 2000,
            'priceRub' => 900000.0,
            'priceEur' => 10000.0,
        ]), 2026);

        $this->assertSame(396000, $result->dutyRub);
        $this->assertSame('2,2 € за 1 см³ рабочего объёма', $result->dutyNote);
        $this->assertSame(9600, $result->exciseRub);
        $this->assertSame(287232, $result->vatRub);
        $this->assertSame(4924, $result->feeRub);
        $this->assertSame(1408800, $result->utilization->amount);
        $this->assertSame(2106556, $result->totalRub);
    }

    public function test_commercial_diesel_car_uses_diesel_duty_scale(): void
    {
        $result = $this->calculator()->calculate($this->input([
            'importer' => CustomsInput::IMPORTER_COMMERCIAL,
            'engine' => CustomsInput::ENGINE_DIESEL,
            'age' => CustomsInput::AGE_3_TO_5,
            'volumeCc' => 2500,
            'powerKw' => 147.07,
            'powerHp' => 200.0,
            'priceRub' => 1000000.0,
            'priceEur' => 11111.11,
        ]), 2026);

        $this->assertSame(200000, $result->dutyRub);
        $this->assertStringContainsString('20% стоимости, но не менее 0,4 €/см³', $result->dutyNote);
        // 200 л. с. — верхняя граница диапазона «свыше 150 до 200»: 613 ₽/л. с.
        $this->assertSame(613, $result->exciseRate);
        $this->assertSame(122600, $result->exciseRub);
        $this->assertSame(290972, $result->vatRub);
        $this->assertSame(4924, $result->feeRub);
        $this->assertSame(3501600, $result->utilization->amount);
        $this->assertSame(4120096, $result->totalRub);
    }

    public function test_commercial_duty_uses_minimum_per_cc_when_percentage_is_lower(): void
    {
        // 20% от 500 000 ₽ = 100 000 ₽, минимум 0,4 €/см³ × 2500 × 90 = 90 000 ₽ — процент выше;
        // при цене 400 000 ₽: 20% = 80 000 ₽ < 90 000 ₽ — начисляется минимум.
        $result = $this->calculator()->calculate($this->input([
            'importer' => CustomsInput::IMPORTER_COMMERCIAL,
            'engine' => CustomsInput::ENGINE_DIESEL,
            'age' => CustomsInput::AGE_3_TO_5,
            'volumeCc' => 2500,
            'powerKw' => 147.07,
            'powerHp' => 200.0,
            'priceRub' => 400000.0,
            'priceEur' => 4444.44,
        ]), 2026);

        $this->assertSame(90000, $result->dutyRub);
        $this->assertStringContainsString('минимум за см³', $result->dutyNote);
    }

    public function test_excise_rates_follow_the_year(): void
    {
        $y2026 = $this->calculator()->calculate($this->input([
            'importer' => CustomsInput::IMPORTER_COMMERCIAL,
            'age' => CustomsInput::AGE_LT3,
            'priceRub' => 2000000.0,
            'priceEur' => 22222.22,
        ]), 2026);
        $y2027 = $this->calculator()->calculate($this->input([
            'importer' => CustomsInput::IMPORTER_COMMERCIAL,
            'age' => CustomsInput::AGE_LT3,
            'priceRub' => 2000000.0,
            'priceEur' => 22222.22,
        ]), 2027);

        $this->assertSame(64, $y2026->exciseRate);
        $this->assertSame(9600, $y2026->exciseRub);
        $this->assertSame(68, $y2027->exciseRate);
        $this->assertSame(10200, $y2027->exciseRub);
    }

    public function test_customs_fee_scale_uses_2026_rates(): void
    {
        $tenMillion = $this->calculator()->calculate($this->input([
            'age' => CustomsInput::AGE_GT7,
            'priceRub' => 10000000.0,
            'priceEur' => 111111.11,
        ]), 2026);
        $overTenMillion = $this->calculator()->calculate($this->input([
            'age' => CustomsInput::AGE_GT7,
            'priceRub' => 10000001.0,
            'priceEur' => 111111.12,
        ]), 2026);

        $this->assertSame(49240, $tenMillion->feeRub);
        $this->assertSame(73860, $overTenMillion->feeRub);
    }
}
