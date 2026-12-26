<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

/**
 * Результат расчёта таможенных платежей при ввозе легкового автомобиля.
 */
final readonly class CustomsResult
{
    public function __construct(
        public int $dutyRub,
        public string $dutyNote,
        public int $exciseRub,
        public int $exciseRate,
        public int $vatRub,
        public int $vatRate,
        public int $feeRub,
        public UtilizationResult $utilization,
        public int $totalRub,
        public int $priceRub,
        public int $totalWithCarRub,
    ) {
    }
}
