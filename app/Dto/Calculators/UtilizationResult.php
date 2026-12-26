<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

/**
 * Результат расчёта утилизационного сбора.
 */
final readonly class UtilizationResult
{
    public function __construct(
        public int $year,
        public int $baseRate,
        public float $coefficient,
        public int $amount,
        public bool $preferential,
        public ?int $volumeMax,
        public ?float $powerMinKw,
        public ?float $powerMaxKw,
    ) {
    }
}
