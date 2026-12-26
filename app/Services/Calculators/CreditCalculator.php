<?php

declare(strict_types=1);

namespace App\Services\Calculators;

use App\DTO\Calculators\CreditInput;
use App\DTO\Calculators\CreditResult;

/**
 * Автокредит: аннуитетные или дифференцированные платежи.
 *
 * Аннуитет:  P = S × r / (1 − (1 + r)^(−n)),  r = ставка / 12 / 100.
 * Дифференцированный: платёж_i = S / n + остаток × r; проценты = S × r × (n + 1) / 2.
 */
final class CreditCalculator
{
    public function calculate(CreditInput $input): CreditResult
    {
        $advanceAmount = round($input->price * $input->advancePercent / 100, 2);
        $loanAmount = round($input->price - $advanceAmount, 2);
        $monthlyRate = $input->rate / 100 / 12;

        if ($input->type === CreditInput::DIFFERENTIATED) {
            $principal = $loanAmount / $input->termMonths;
            $firstPayment = round($principal + $loanAmount * $monthlyRate, 2);
            $lastPayment = round($principal + $principal * $monthlyRate, 2);
            $overpay = round($loanAmount * $monthlyRate * ($input->termMonths + 1) / 2, 2);
            $totalPayments = round($loanAmount + $overpay, 2);

            return new CreditResult(
                price: $input->price,
                advanceAmount: $advanceAmount,
                loanAmount: $loanAmount,
                rate: $input->rate,
                termMonths: $input->termMonths,
                type: $input->type,
                monthlyPayment: $firstPayment,
                lastPayment: $lastPayment,
                overpay: $overpay,
                totalPayments: $totalPayments,
                totalCost: round($advanceAmount + $totalPayments, 2),
                monthlyRate: $monthlyRate,
            );
        }

        $payment = $monthlyRate > 0
            ? $loanAmount * $monthlyRate / (1 - (1 + $monthlyRate) ** -$input->termMonths)
            : $loanAmount / $input->termMonths;
        $totalPayments = round($payment * $input->termMonths, 2);

        return new CreditResult(
            price: $input->price,
            advanceAmount: $advanceAmount,
            loanAmount: $loanAmount,
            rate: $input->rate,
            termMonths: $input->termMonths,
            type: $input->type,
            monthlyPayment: round($payment, 2),
            lastPayment: null,
            overpay: round($totalPayments - $loanAmount, 2),
            totalPayments: $totalPayments,
            totalCost: round($advanceAmount + $totalPayments, 2),
            monthlyRate: $monthlyRate,
        );
    }
}
