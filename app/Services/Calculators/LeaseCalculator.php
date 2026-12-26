<?php

declare(strict_types=1);

namespace App\Services\Calculators;

use App\DTO\Calculators\LeaseInput;
use App\DTO\Calculators\LeaseResult;

/**
 * Лизинг автомобиля: аннуитетные платежи по ставке финансирования с учётом аванса
 * и выкупной стоимости (остаточной цены).
 *
 * P = (S − B / (1 + r)^n) × r / (1 − (1 + r)^(−n)),
 * где S — сумма финансирования (стоимость − аванс), B — выкупная стоимость,
 * r = ставка / 12 / 100, n — срок в месяцах.
 */
final class LeaseCalculator
{
    public function calculate(LeaseInput $input): LeaseResult
    {
        $advanceAmount = round($input->price * $input->advancePercent / 100, 2);
        $buyoutAmount = round($input->price * $input->buyoutPercent / 100, 2);
        $financed = round($input->price - $advanceAmount, 2);
        $monthlyRate = $input->rate / 100 / 12;

        if ($monthlyRate > 0) {
            $discount = (1 + $monthlyRate) ** -$input->termMonths;
            $payment = ($financed - $buyoutAmount * $discount) * $monthlyRate / (1 - $discount);
        } else {
            $payment = ($financed - $buyoutAmount) / $input->termMonths;
        }

        $totalLeasePayments = round($payment * $input->termMonths, 2);
        $totalCost = round($advanceAmount + $totalLeasePayments + $buyoutAmount, 2);
        $udorozhanie = round($totalCost - $input->price, 2);
        $udorozhaniePercent = round($udorozhanie / $input->price * 100, 2);

        return new LeaseResult(
            price: $input->price,
            advanceAmount: $advanceAmount,
            buyoutAmount: $buyoutAmount,
            financed: $financed,
            rate: $input->rate,
            termMonths: $input->termMonths,
            payment: round($payment, 2),
            totalLeasePayments: $totalLeasePayments,
            totalCost: $totalCost,
            udorozhanie: $udorozhanie,
            udorozhaniePercent: $udorozhaniePercent,
            annualUdorozhaniePercent: round($udorozhaniePercent / ($input->termMonths / 12), 2),
        );
    }
}
