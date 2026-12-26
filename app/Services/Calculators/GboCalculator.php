<?php

declare(strict_types=1);

namespace App\Services\Calculators;

use App\DTO\Calculators\GboInput;
use App\DTO\Calculators\GboResult;

/**
 * Окупаемость ГБО: экономия на километр, срок окупаемости и чистая выгода за срок владения.
 */
final class GboCalculator
{
    public function calculate(GboInput $input): GboResult
    {
        $maxPaybackMonths = (float) config('calculators.gbo.max_payback_months', 60);

        $petrolPer100 = $input->consumptionPetrol * $input->pricePetrol;
        $gasPer100 = $input->consumptionGas * $input->priceGas;
        $savingPer100 = $petrolPer100 - $gasPer100;
        $savingPerKm = $savingPer100 / 100;
        $savingPerYear = $savingPerKm * $input->annualKm - $input->servicePerYear;

        $paybackKm = $savingPerKm > 0 ? $input->installCost / $savingPerKm : null;
        $paybackMonths = $savingPerYear > 0 ? $input->installCost / $savingPerYear * 12 : null;
        $netSavingForTerm = $savingPerYear * $input->years - $input->installCost;

        $verdict = match (true) {
            $savingPerYear <= 0 || $paybackMonths === null => 'fail',
            $paybackMonths > $maxPaybackMonths => 'warn',
            default => 'ok',
        };

        return new GboResult(
            consumptionPetrol: $input->consumptionPetrol,
            pricePetrol: $input->pricePetrol,
            consumptionGas: $input->consumptionGas,
            priceGas: $input->priceGas,
            installCost: $input->installCost,
            annualKm: $input->annualKm,
            servicePerYear: $input->servicePerYear,
            years: $input->years,
            petrolPer100: round($petrolPer100, 2),
            gasPer100: round($gasPer100, 2),
            savingPer100: round($savingPer100, 2),
            savingPerKm: round($savingPerKm, 2),
            savingPerYear: round($savingPerYear, 2),
            paybackKm: $paybackKm === null ? null : round($paybackKm, 1),
            paybackMonths: $paybackMonths === null ? null : round($paybackMonths, 1),
            netSavingForTerm: round($netSavingForTerm, 2),
            verdict: $verdict,
        );
    }
}
