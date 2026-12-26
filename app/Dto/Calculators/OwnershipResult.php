<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

/**
 * Результат расчёта стоимости владения автомобилем.
 */
final readonly class OwnershipResult
{
    public function __construct(
        public float $price,
        public int $years,
        public float $annualKm,
        public float $consumption,
        public float $fuelPrice,
        public float $insurancePerYear,
        public float $servicePerYear,
        public float $otherPerYear,
        public float $fuelPerYear,
        public float $runningPerYear,
        public float $residualValue,
        public float $depreciationTotal,
        public float $depreciationPerYear,
        public float $totalPerYear,
        public float $totalForTerm,
        public int $totalKm,
        public float $costPerKm,
        public float $runningCostPerKm,
        public float $fuelShare,
        public float $insuranceShare,
        public float $serviceShare,
        public float $otherShare,
        public float $depreciationShare,
    ) {
    }
}
