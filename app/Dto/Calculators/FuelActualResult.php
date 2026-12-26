<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

/**
 * Результат расчёта фактического расхода топлива.
 */
final readonly class FuelActualResult
{
    public function __construct(
        public float $distance,
        public float $liters,
        public float $price,
        public float $consumption,
        public float $cost,
        public float $costPerKm,
        public float $costPer100,
    ) {
    }
}
