<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

/**
 * Результат расчёта окупаемости ГБО.
 */
final readonly class GboResult
{
    public function __construct(
        public float $consumptionPetrol,
        public float $pricePetrol,
        public float $consumptionGas,
        public float $priceGas,
        public float $installCost,
        public float $annualKm,
        public float $servicePerYear,
        public int $years,
        public float $petrolPer100,
        public float $gasPer100,
        public float $savingPer100,
        public float $savingPerKm,
        public float $savingPerYear,
        public ?float $paybackKm,
        public ?float $paybackMonths,
        public float $netSavingForTerm,
        public string $verdict,
    ) {
    }
}
