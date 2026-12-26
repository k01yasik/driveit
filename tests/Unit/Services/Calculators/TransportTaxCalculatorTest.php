<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Calculators;

use App\DTO\Calculators\TransportTaxInput;
use App\Services\Calculators\TransportTaxCalculator;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Транспортный налог на легковые автомобили: региональные ставки 2026 года,
 * коэффициент владения (месяцы/12) и повышающий коэффициент ×3 для дорогих авто.
 */
class TransportTaxCalculatorTest extends TestCase
{
    private function calculator(): TransportTaxCalculator
    {
        return new TransportTaxCalculator();
    }

    private function input(string $region, float $hp, int $months = 12, float $multiplier = 1.0): TransportTaxInput
    {
        return new TransportTaxInput($region, $hp, $months, $multiplier);
    }

    public function test_moscow_rates_for_2026(): void
    {
        $cases = [
            [100, 14.0, 1400],
            [120, 31.0, 3720],
            [140, 35.0, 4900],
            [160, 50.0, 8000],
            [220, 75.0, 16500],
            [250, 75.0, 18750],
            [251, 150.0, 37650],
        ];

        foreach ($cases as [$hp, $rate, $amount]) {
            $result = $this->calculator()->calculate($this->input('77', $hp), 2026);

            $this->assertSame('Москва', $result->regionName);
            $this->assertSame($rate, $result->rate, 'ставка для ' . $hp . ' л. с.');
            $this->assertSame($amount, $result->amount, 'налог для ' . $hp . ' л. с.');
        }
    }

    public function test_months_of_ownership_scale_the_tax(): void
    {
        $result = $this->calculator()->calculate($this->input('77', 150, 6), 2026);

        // 35 ₽ × 150 л. с. × 6/12 = 2 625 ₽
        $this->assertSame(35.0, $result->rate);
        $this->assertSame(0.5, $result->monthsFactor);
        $this->assertSame(2625, $result->amount);
    }

    public function test_luxury_multiplier_triples_the_tax(): void
    {
        $result = $this->calculator()->calculate($this->input('77', 120, 6, 3.0), 2026);

        // 31 ₽ × 120 л. с. × 0,5 × 3 = 5 580 ₽
        $this->assertSame(3.0, $result->multiplier);
        $this->assertSame(5580, $result->amount);
    }

    public function test_other_regions_use_their_own_rates(): void
    {
        $saintPetersburg = $this->calculator()->calculate($this->input('78', 120), 2026);
        $tatarstan = $this->calculator()->calculate($this->input('16', 80), 2026);
        $khanty = $this->calculator()->calculate($this->input('86', 110), 2026);
        $chelyabinsk = $this->calculator()->calculate($this->input('74', 120), 2026);
        $kemeroVo = $this->calculator()->calculate($this->input('42', 80), 2026);
        $sirius = $this->calculator()->calculate($this->input('99', 100), 2026);

        $this->assertSame(35.0, $saintPetersburg->rate);
        $this->assertSame(4200, $saintPetersburg->amount);
        $this->assertSame(10.0, $tatarstan->rate);
        $this->assertSame(800, $tatarstan->amount);
        $this->assertSame(17.5, $khanty->rate);
        $this->assertSame(1925, $khanty->amount);
        // Челябинская область: с 2026 года ставки выросли (100–150 л. с. — 27 ₽).
        $this->assertSame(27.0, $chelyabinsk->rate);
        $this->assertSame(3240, $chelyabinsk->amount);
        // Кемеровская область: с 2026 года до 100 л. с. — 8 ₽.
        $this->assertSame(8.0, $kemeroVo->rate);
        $this->assertSame(640, $kemeroVo->amount);
        // Федеральная территория «Сириус».
        $this->assertSame(2.5, $sirius->rate);
        $this->assertSame(250, $sirius->amount);
    }

    public function test_band_belongs_to_the_upper_boundary_inclusive(): void
    {
        // Пермский край: 100–125 л. с. — 33 ₽, 125–150 — 35 ₽.
        $low = $this->calculator()->calculate($this->input('59', 125), 2026);
        $high = $this->calculator()->calculate($this->input('59', 126), 2026);

        $this->assertSame(33.0, $low->rate);
        $this->assertSame(35.0, $high->rate);
    }

    public function test_unknown_region_or_power_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator()->calculate($this->input('00', 100), 2026);
    }

    public function test_zero_power_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator()->calculate($this->input('77', 0), 2026);
    }
}
