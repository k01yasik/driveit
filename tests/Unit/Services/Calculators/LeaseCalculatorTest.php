<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Calculators;

use App\DTO\Calculators\LeaseInput;
use App\Services\Calculators\LeaseCalculator;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Лизинг автомобиля: аннуитетные платежи по ставке финансирования, аванс, выкупная стоимость
 * и удорожание за срок договора.
 */
class LeaseCalculatorTest extends TestCase
{
    private function calculator(): LeaseCalculator
    {
        return new LeaseCalculator();
    }

    public function test_annuity_with_buyout(): void
    {
        // 1 500 000 ₽, аванс 20 % (300 000 ₽), 36 месяцев, 15 % годовых, выкуп 10 % (150 000 ₽).
        $result = $this->calculator()->calculate(new LeaseInput(1500000, 20, 36, 15, 10));

        $this->assertSame(300000.0, $result->advanceAmount);
        $this->assertSame(150000.0, $result->buyoutAmount);
        $this->assertSame(1200000.0, $result->financed);
        $this->assertSame(38273.59, $result->payment);
        $this->assertSame(1377849.42, $result->totalLeasePayments);
        $this->assertSame(1827849.42, $result->totalCost);
        $this->assertSame(327849.42, $result->udorozhanie);
        $this->assertSame(21.86, $result->udorozhaniePercent);
        $this->assertSame(7.29, $result->annualUdorozhaniePercent);
    }

    public function test_zero_buyout_increases_monthly_payment(): void
    {
        $result = $this->calculator()->calculate(new LeaseInput(1500000, 20, 36, 15, 0));

        $this->assertSame(0.0, $result->buyoutAmount);
        $this->assertSame(41598.39, $result->payment);
        $this->assertSame(1797542.19, $result->totalCost);
        $this->assertSame(297542.19, $result->udorozhanie);
        $this->assertSame(19.84, $result->udorozhaniePercent);
    }

    public function test_zero_rate_and_zero_buyout_has_no_markup(): void
    {
        $result = $this->calculator()->calculate(new LeaseInput(1500000, 20, 36, 0, 0));

        $this->assertSame(33333.33, $result->payment);
        $this->assertSame(1500000.0, $result->totalCost);
        $this->assertSame(0.0, $result->udorozhanie);
        $this->assertSame(0.0, $result->udorozhaniePercent);
    }

    public function test_high_buyout_lowers_payment_and_markup(): void
    {
        // 1 000 000 ₽, аванс 10 %, 24 месяца, 10 % годовых, выкуп 20 %.
        $result = $this->calculator()->calculate(new LeaseInput(1000000, 10, 24, 10, 20));

        $this->assertSame(100000.0, $result->advanceAmount);
        $this->assertSame(200000.0, $result->buyoutAmount);
        $this->assertSame(900000.0, $result->financed);
        $this->assertSame(33968.12, $result->payment);
        $this->assertSame(1115234.76, $result->totalCost);
        $this->assertSame(115234.76, $result->udorozhanie);
        $this->assertSame(11.52, $result->udorozhaniePercent);
        $this->assertSame(5.76, $result->annualUdorozhaniePercent);
    }

    public function test_validation_rejects_buyout_above_price(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LeaseInput(1000000, 10, 24, 10, 70);
    }

    public function test_validation_rejects_short_term(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LeaseInput(1000000, 10, 3, 10, 10);
    }
}
