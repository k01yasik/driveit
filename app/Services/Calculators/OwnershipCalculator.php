<?php

declare(strict_types=1);

namespace App\Services\Calculators;

use App\DTO\Calculators\OwnershipInput;
use App\DTO\Calculators\OwnershipResult;

/**
 * Стоимость владения автомобилем (TCO).
 *
 * Топливо за год = пробег / 100 × расход × цена топлива.
 * Эксплуатационные расходы = топливо + страховка + ТО и ремонт + прочие.
 * Амортизация за срок = цена − остаточная стоимость; за год = амортизация / срок.
 * Стоимость владения за год = эксплуатационные расходы + амортизация за год.
 */
final class OwnershipCalculator
{
    public function calculate(OwnershipInput $input): OwnershipResult
    {
        $fuelPerYear = $input->annualKm / 100 * $input->consumption * $input->fuelPrice;
        $runningPerYear = $fuelPerYear + $input->insurancePerYear + $input->servicePerYear + $input->otherPerYear;

        $residualValue = $input->price * $input->residualPercent / 100;
        $depreciationTotal = $input->price - $residualValue;
        $depreciationPerYear = $depreciationTotal / $input->years;

        $totalPerYear = $runningPerYear + $depreciationPerYear;
        $totalForTerm = $totalPerYear * $input->years;
        $totalKm = (int) round($input->annualKm * $input->years);

        $share = fn (float $value): float => $totalPerYear > 0 ? round($value / $totalPerYear * 100, 2) : 0.0;

        return new OwnershipResult(
            price: $input->price,
            years: $input->years,
            annualKm: $input->annualKm,
            consumption: $input->consumption,
            fuelPrice: $input->fuelPrice,
            insurancePerYear: $input->insurancePerYear,
            servicePerYear: $input->servicePerYear,
            otherPerYear: $input->otherPerYear,
            fuelPerYear: round($fuelPerYear, 2),
            runningPerYear: round($runningPerYear, 2),
            residualValue: round($residualValue, 2),
            depreciationTotal: round($depreciationTotal, 2),
            depreciationPerYear: round($depreciationPerYear, 2),
            totalPerYear: round($totalPerYear, 2),
            totalForTerm: round($totalForTerm, 2),
            totalKm: $totalKm,
            costPerKm: round($totalForTerm / $totalKm, 2),
            runningCostPerKm: round($runningPerYear / $input->annualKm, 2),
            fuelShare: $share($fuelPerYear),
            insuranceShare: $share($input->insurancePerYear),
            serviceShare: $share($input->servicePerYear),
            otherShare: $share($input->otherPerYear),
            depreciationShare: $share($depreciationPerYear),
        );
    }
}
