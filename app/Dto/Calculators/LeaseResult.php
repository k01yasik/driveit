<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

/**
 * Результат расчёта лизинга автомобиля.
 */
final readonly class LeaseResult
{
    public function __construct(
        public float $price,
        public float $advanceAmount,
        public float $buyoutAmount,
        public float $financed,
        public float $rate,
        public int $termMonths,
        public float $payment,
        public float $totalLeasePayments,
        public float $totalCost,
        public float $udorozhanie,
        public float $udorozhaniePercent,
        public float $annualUdorozhaniePercent,
    ) {
    }
}
