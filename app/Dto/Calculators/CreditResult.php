<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

/**
 * Результат расчёта автокредита.
 */
final readonly class CreditResult
{
    public function __construct(
        public float $price,
        public float $advanceAmount,
        public float $loanAmount,
        public float $rate,
        public int $termMonths,
        public string $type,
        public float $monthlyPayment,
        public ?float $lastPayment,
        public float $overpay,
        public float $totalPayments,
        public float $totalCost,
        public float $monthlyRate,
    ) {
    }
}
