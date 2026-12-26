<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

/**
 * Результат расчёта транспортного налога.
 */
final readonly class TransportTaxResult
{
    public function __construct(
        public string $regionCode,
        public string $regionName,
        public float $rate,
        public float $bandFrom,
        public ?float $bandTo,
        public float $powerHp,
        public int $months,
        public float $monthsFactor,
        public float $multiplier,
        public int $amount,
    ) {
    }
}
