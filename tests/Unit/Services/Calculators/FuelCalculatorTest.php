<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Calculators;

use App\DTO\Calculators\FuelActualInput;
use App\DTO\Calculators\FuelTripInput;
use App\Services\Calculators\FuelCalculator;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Калькулятор расхода топлива: стоимость поездки и фактический расход по заправке.
 */
class FuelCalculatorTest extends TestCase
{
    private function calculator(): FuelCalculator
    {
        return new FuelCalculator();
    }

    public function test_trip_cost_for_500_km(): void
    {
        // 8,5 л/100 км, 62 ₽/л, 500 км: 42,5 л, 2 635 ₽, 5,27 ₽/км.
        $result = $this->calculator()->trip(new FuelTripInput(8.5, 62, 500));

        $this->assertSame(42.5, $result->liters);
        $this->assertSame(2635.0, $result->cost);
        $this->assertSame(5.27, $result->costPerKm);
    }

    public function test_trip_cost_for_100_km(): void
    {
        $result = $this->calculator()->trip(new FuelTripInput(8.5, 62, 100));

        $this->assertSame(8.5, $result->liters);
        $this->assertSame(527.0, $result->cost);
        $this->assertSame(5.27, $result->costPerKm);
    }

    public function test_trip_cost_for_1000_km_diesel(): void
    {
        $result = $this->calculator()->trip(new FuelTripInput(12, 70, 1000));

        $this->assertSame(120.0, $result->liters);
        $this->assertSame(8400.0, $result->cost);
        $this->assertSame(8.4, $result->costPerKm);
    }

    public function test_trip_cost_with_fractional_values(): void
    {
        $result = $this->calculator()->trip(new FuelTripInput(6.2, 59.9, 320));

        $this->assertSame(19.84, $result->liters);
        $this->assertSame(1188.42, $result->cost);
        $this->assertSame(3.71, $result->costPerKm);
    }

    public function test_actual_consumption_by_refuel(): void
    {
        // 450 км, 38 л, 62 ₽/л: 8,44 л/100 км, 2 356 ₽, 5,24 ₽/км, 523,56 ₽ на 100 км.
        $result = $this->calculator()->actual(new FuelActualInput(450, 38, 62));

        $this->assertSame(8.44, $result->consumption);
        $this->assertSame(2356.0, $result->cost);
        $this->assertSame(5.24, $result->costPerKm);
        $this->assertSame(523.56, $result->costPer100);
    }

    public function test_actual_consumption_round_values(): void
    {
        $result = $this->calculator()->actual(new FuelActualInput(500, 40, 60));

        $this->assertSame(8.0, $result->consumption);
        $this->assertSame(2400.0, $result->cost);
        $this->assertSame(4.8, $result->costPerKm);
        $this->assertSame(480.0, $result->costPer100);
    }

    public function test_zero_consumption_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new FuelTripInput(0, 62, 500);
    }

    public function test_zero_distance_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new FuelActualInput(0, 38, 62);
    }

    public function test_zero_liters_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new FuelActualInput(450, 0, 62);
    }

    public function test_zero_price_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new FuelTripInput(8.5, 0, 500);
    }
}
