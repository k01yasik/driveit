<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Calculators;

use App\DTO\Calculators\OwnershipInput;
use App\Services\Calculators\OwnershipCalculator;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Стоимость владения автомобилем: топливо, страховка, ТО, прочие расходы и амортизация.
 */
class OwnershipCalculatorTest extends TestCase
{
    private function calculator(): OwnershipCalculator
    {
        return new OwnershipCalculator();
    }

    public function test_full_example(): void
    {
        // 2 000 000 ₽, 5 лет, 15 000 км/год, 8,5 л/100 км, 62 ₽/л, остаточная 45 %,
        // страховка 60 000 ₽/год, ТО и ремонт 40 000 ₽/год, прочие 25 000 ₽/год.
        $result = $this->calculator()->calculate(new OwnershipInput(
            price: 2000000,
            years: 5,
            annualKm: 15000,
            consumption: 8.5,
            fuelPrice: 62,
            residualPercent: 45,
            insurancePerYear: 60000,
            servicePerYear: 40000,
            otherPerYear: 25000,
        ));

        $this->assertSame(79050.0, $result->fuelPerYear);
        $this->assertSame(204050.0, $result->runningPerYear);
        $this->assertSame(900000.0, $result->residualValue);
        $this->assertSame(1100000.0, $result->depreciationTotal);
        $this->assertSame(220000.0, $result->depreciationPerYear);
        $this->assertSame(424050.0, $result->totalPerYear);
        $this->assertSame(2120250.0, $result->totalForTerm);
        $this->assertSame(75000, $result->totalKm);
        $this->assertSame(28.27, $result->costPerKm);
        $this->assertSame(13.6, $result->runningCostPerKm);
        $this->assertSame(18.64, $result->fuelShare);
        $this->assertSame(14.15, $result->insuranceShare);
        $this->assertSame(9.43, $result->serviceShare);
        $this->assertSame(5.9, $result->otherShare);
        $this->assertSame(51.88, $result->depreciationShare);
    }

    public function test_three_year_example(): void
    {
        // 1 500 000 ₽, 3 года, 20 000 км/год, 7 л/100 км, 60 ₽/л, остаточная 60 %,
        // страховка 50 000, ТО 30 000, прочие 20 000.
        $result = $this->calculator()->calculate(new OwnershipInput(
            price: 1500000,
            years: 3,
            annualKm: 20000,
            consumption: 7,
            fuelPrice: 60,
            residualPercent: 60,
            insurancePerYear: 50000,
            servicePerYear: 30000,
            otherPerYear: 20000,
        ));

        $this->assertSame(84000.0, $result->fuelPerYear);
        $this->assertSame(184000.0, $result->runningPerYear);
        $this->assertSame(900000.0, $result->residualValue);
        $this->assertSame(200000.0, $result->depreciationPerYear);
        $this->assertSame(384000.0, $result->totalPerYear);
        $this->assertSame(1152000.0, $result->totalForTerm);
        $this->assertSame(60000, $result->totalKm);
        $this->assertSame(19.2, $result->costPerKm);
        $this->assertSame(9.2, $result->runningCostPerKm);
    }

    public function test_full_residual_value_means_no_depreciation(): void
    {
        $result = $this->calculator()->calculate(new OwnershipInput(
            price: 1000000,
            years: 5,
            annualKm: 10000,
            consumption: 6,
            fuelPrice: 60,
            residualPercent: 100,
            insurancePerYear: 0,
            servicePerYear: 0,
            otherPerYear: 0,
        ));

        $this->assertSame(36000.0, $result->fuelPerYear);
        $this->assertSame(36000.0, $result->totalPerYear);
        $this->assertSame(0.0, $result->depreciationPerYear);
        $this->assertSame(3.6, $result->costPerKm);
        $this->assertSame(100.0, $result->fuelShare);
        $this->assertSame(0.0, $result->depreciationShare);
    }

    public function test_validation_rejects_zero_price(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new OwnershipInput(0, 5, 15000, 8.5, 62, 45, 60000, 40000, 25000);
    }

    public function test_validation_rejects_zero_years(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new OwnershipInput(2000000, 0, 15000, 8.5, 62, 45, 60000, 40000, 25000);
    }

    public function test_validation_rejects_residual_above_100_percent(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new OwnershipInput(2000000, 5, 15000, 8.5, 62, 150, 60000, 40000, 25000);
    }

    public function test_validation_rejects_zero_mileage(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new OwnershipInput(2000000, 5, 0, 8.5, 62, 45, 60000, 40000, 25000);
    }
}
