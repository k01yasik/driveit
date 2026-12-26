<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Calculators;

use App\DTO\Calculators\ServiceInput;
use App\Services\Calculators\ServiceCalculator;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Калькулятор стоимости ТО: плановые обслуживания по интервалу, внеплановый ремонт,
 * расходы за год, за срок владения и на километр.
 */
class ServiceCalculatorTest extends TestCase
{
    private function calculator(): ServiceCalculator
    {
        return new ServiceCalculator();
    }

    public function test_planned_and_extra_costs(): void
    {
        // Интервал 15 000 км, ТО 12 000 ₽, 20 000 км в год, 5 лет, внеплановый ремонт 10 000 ₽/год.
        $result = $this->calculator()->calculate(new ServiceInput(15000, 12000, 20000, 5, 10000));

        $this->assertSame(1.33, $result->servicesPerYear);
        $this->assertSame(16000.0, $result->plannedPerYear);
        $this->assertSame(26000.0, $result->totalPerYear);
        $this->assertSame(6.67, $result->servicesForTerm);
        $this->assertSame(80000.0, $result->plannedForTerm);
        $this->assertSame(130000.0, $result->totalForTerm);
        $this->assertSame(1.3, $result->costPerKm);
    }

    public function test_second_example(): void
    {
        // Интервал 10 000 км, ТО 8 000 ₽, 15 000 км в год, 3 года, внеплановый ремонт 5 000 ₽/год.
        $result = $this->calculator()->calculate(new ServiceInput(10000, 8000, 15000, 3, 5000));

        $this->assertSame(1.5, $result->servicesPerYear);
        $this->assertSame(12000.0, $result->plannedPerYear);
        $this->assertSame(17000.0, $result->totalPerYear);
        $this->assertSame(4.5, $result->servicesForTerm);
        $this->assertSame(36000.0, $result->plannedForTerm);
        $this->assertSame(51000.0, $result->totalForTerm);
        $this->assertSame(1.13, $result->costPerKm);
    }

    public function test_exact_interval_without_extra(): void
    {
        $result = $this->calculator()->calculate(new ServiceInput(15000, 12000, 15000, 1, 0));

        $this->assertSame(1.0, $result->servicesPerYear);
        $this->assertSame(12000.0, $result->plannedPerYear);
        $this->assertSame(12000.0, $result->totalPerYear);
        $this->assertSame(1.0, $result->servicesForTerm);
        $this->assertSame(12000.0, $result->totalForTerm);
        $this->assertSame(0.8, $result->costPerKm);
    }

    public function test_validation_rejects_zero_interval(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ServiceInput(0, 12000, 20000, 5, 10000);
    }

    public function test_validation_rejects_zero_service_cost(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ServiceInput(15000, 0, 20000, 5, 10000);
    }

    public function test_validation_rejects_zero_mileage(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ServiceInput(15000, 12000, 0, 5, 10000);
    }

    public function test_validation_rejects_negative_extra(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ServiceInput(15000, 12000, 20000, 5, -1);
    }
}
