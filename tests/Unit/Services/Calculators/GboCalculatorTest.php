<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Calculators;

use App\DTO\Calculators\GboInput;
use App\Services\Calculators\GboCalculator;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Калькулятор окупаемости ГБО: экономия на километр, срок окупаемости и выгода за срок владения.
 */
class GboCalculatorTest extends TestCase
{
    private function calculator(): GboCalculator
    {
        return new GboCalculator();
    }

    private function input(): GboInput
    {
        // Бензин 9 л × 62 ₽ = 558 ₽/100 км; газ 11 л × 28 ₽ = 308 ₽/100 км; установка 60 000 ₽;
        // 15 000 км в год; обслуживание 3 000 ₽/год; срок владения 5 лет.
        return new GboInput(
            consumptionPetrol: 9,
            pricePetrol: 62,
            consumptionGas: 11,
            priceGas: 28,
            installCost: 60000,
            annualKm: 15000,
            servicePerYear: 3000,
            years: 5,
        );
    }

    public function test_savings_and_payback(): void
    {
        $result = $this->calculator()->calculate($this->input());

        $this->assertSame(558.0, $result->petrolPer100);
        $this->assertSame(308.0, $result->gasPer100);
        $this->assertSame(250.0, $result->savingPer100);
        $this->assertSame(2.5, $result->savingPerKm);
        $this->assertSame(34500.0, $result->savingPerYear);
        $this->assertSame(24000.0, $result->paybackKm);
        $this->assertSame(20.9, $result->paybackMonths);
        $this->assertSame(112500.0, $result->netSavingForTerm);
        $this->assertSame('ok', $result->verdict);
    }

    public function test_expensive_gas_never_pays_off(): void
    {
        $result = $this->calculator()->calculate(new GboInput(9, 62, 11, 60, 60000, 15000, 3000, 5));

        $this->assertSame(-102.0, $result->savingPer100);
        $this->assertSame(-1.02, $result->savingPerKm);
        $this->assertSame(-18300.0, $result->savingPerYear);
        $this->assertNull($result->paybackKm);
        $this->assertNull($result->paybackMonths);
        $this->assertSame(-151500.0, $result->netSavingForTerm);
        $this->assertSame('fail', $result->verdict);
    }

    public function test_equal_cost_per_kilometre_never_pays_off(): void
    {
        $result = $this->calculator()->calculate(new GboInput(10, 50, 10, 50, 60000, 15000, 0, 5));

        $this->assertSame(0.0, $result->savingPerKm);
        $this->assertSame(0.0, $result->savingPerYear);
        $this->assertNull($result->paybackMonths);
        $this->assertSame('fail', $result->verdict);
    }

    public function test_slow_payback_is_warned(): void
    {
        // Экономия 22 500 ₽/год при установке 200 000 ₽ — окупаемость 8,9 года.
        $result = $this->calculator()->calculate(new GboInput(8, 60, 9, 25, 200000, 10000, 3000, 5));

        $this->assertSame(22500.0, $result->savingPerYear);
        $this->assertSame(78431.4, $result->paybackKm);
        $this->assertSame(106.7, $result->paybackMonths);
        $this->assertSame(-87500.0, $result->netSavingForTerm);
        $this->assertSame('warn', $result->verdict);
    }

    public function test_fractional_example(): void
    {
        $result = $this->calculator()->calculate(new GboInput(8.5, 62, 10, 27.5, 55000, 20000, 2500, 4));

        $this->assertSame(527.0, $result->petrolPer100);
        $this->assertSame(275.0, $result->gasPer100);
        $this->assertSame(252.0, $result->savingPer100);
        $this->assertSame(2.52, $result->savingPerKm);
        $this->assertSame(47900.0, $result->savingPerYear);
        $this->assertSame(21825.4, $result->paybackKm);
        $this->assertSame(13.8, $result->paybackMonths);
        $this->assertSame(136600.0, $result->netSavingForTerm);
        $this->assertSame('ok', $result->verdict);
    }

    public function test_validation_rejects_zero_install_cost(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new GboInput(9, 62, 11, 28, 0, 15000, 3000, 5);
    }

    public function test_validation_rejects_zero_mileage(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new GboInput(9, 62, 11, 28, 60000, 0, 3000, 5);
    }

    public function test_validation_rejects_zero_price(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new GboInput(9, 0, 11, 28, 60000, 15000, 3000, 5);
    }

    public function test_validation_rejects_zero_years(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new GboInput(9, 62, 11, 28, 60000, 15000, 3000, 0);
    }
}
