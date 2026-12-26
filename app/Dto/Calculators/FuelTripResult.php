<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

/**
 * Результат расчёта стоимости поездки.
 */
final readonly class FuelTripResult
{
    public function __construct(
        public float $consumption,
        public float $price,
        public float $distance,
        public float $liters,
        public float $cost,
        public float $costPerKm,
    ) {
    }
}
