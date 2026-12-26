<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

/**
 * Результат расчёта стоимости технического обслуживания.
 */
final readonly class ServiceResult
{
    public function __construct(
        public float $intervalKm,
        public float $serviceCost,
        public float $annualKm,
        public int $years,
        public float $extraPerYear,
        public float $servicesPerYear,
        public float $plannedPerYear,
        public float $totalPerYear,
        public float $servicesForTerm,
        public float $plannedForTerm,
        public float $totalForTerm,
        public float $costPerKm,
    ) {
    }
}
