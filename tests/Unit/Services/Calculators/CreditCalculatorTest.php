<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Calculators;

use App\DTO\Calculators\CreditInput;
use App\Services\Calculators\CreditCalculator;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Автокредит: аннуитетные и дифференцированные платежи, переплата и полная стоимость.
 */
class CreditCalculatorTest extends TestCase
{
    private function calculator(): CreditCalculator
    {
        return new CreditCalculator();
    }

    public function test_annuity_payment_and_overpay(): void
    {
        // 1 500 000 ₽, взнос 20 % (300 000 ₽), 60 месяцев, 20 % годовых.
        $result = $this->calculator()->calculate(new CreditInput(1500000, 20, 60, 20, CreditInput::ANNUITY));

        $this->assertSame(300000.0, $result->advanceAmount);
        $this->assertSame(1200000.0, $result->loanAmount);
        $this->assertSame(31792.66, $result->monthlyPayment);
        $this->assertNull($result->lastPayment);
        $this->assertSame(707559.63, $result->overpay);
        $this->assertSame(1907559.63, $result->totalPayments);
        $this->assertSame(2207559.63, $result->totalCost);
        $this->assertSame(CreditInput::ANNUITY, $result->type);
    }

    public function test_differentiated_payments_decline_and_cost_less(): void
    {
        $result = $this->calculator()->calculate(new CreditInput(1500000, 20, 60, 20, CreditInput::DIFFERENTIATED));

        // Основной долг 20 000 ₽/мес: первый платёж 40 000 ₽, последний 20 333,33 ₽.
        $this->assertSame(40000.0, $result->monthlyPayment);
        $this->assertSame(20333.33, $result->lastPayment);
        $this->assertSame(610000.0, $result->overpay);
        $this->assertSame(1810000.0, $result->totalPayments);
        $this->assertSame(2110000.0, $result->totalCost);
    }

    public function test_zero_rate_gives_no_overpay(): void
    {
        $result = $this->calculator()->calculate(new CreditInput(1200000, 0, 12, 0, CreditInput::ANNUITY));

        $this->assertSame(100000.0, $result->monthlyPayment);
        $this->assertSame(0.0, $result->overpay);
        $this->assertSame(1200000.0, $result->totalPayments);
        $this->assertSame(0.0, $result->advanceAmount);
    }

    public function test_short_term_annuity(): void
    {
        // 1 500 000 ₽, взнос 20 %, 12 месяцев, 20 % годовых.
        $result = $this->calculator()->calculate(new CreditInput(1500000, 20, 12, 20, CreditInput::ANNUITY));

        $this->assertSame(111161.41, $result->monthlyPayment);
        $this->assertSame(1333936.88, $result->totalPayments);
        $this->assertSame(133936.88, $result->overpay);
        $this->assertSame(1633936.88, $result->totalCost);
    }

    public function test_validation_rejects_wrong_input(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator()->calculate(new CreditInput(1500000, 20, 60, 20, 'balloon'));
    }

    public function test_zero_price_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CreditInput(0, 20, 60, 20, CreditInput::ANNUITY);
    }
}
