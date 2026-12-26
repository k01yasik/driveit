<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Calculators;

use App\DTO\Calculators\TireComparisonInput;
use App\DTO\Calculators\TireSizeInput;
use App\Services\Calculators\TireCalculator;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Шинный калькулятор: размер шины (205/55 R16) и сравнение двух размеров.
 */
class TireCalculatorTest extends TestCase
{
    private function calculator(): TireCalculator
    {
        return new TireCalculator();
    }

    public function test_size_metrics_for_205_55_r16(): void
    {
        $result = $this->calculator()->size(new TireSizeInput(205, 55, 16));

        $this->assertSame(112.75, $result->sidewall);
        $this->assertSame(406.4, $result->rimDiameter);
        $this->assertSame(631.9, $result->outerDiameter);
        $this->assertSame(1985.17, $result->circumference);
        $this->assertSame(504, $result->revsPerKm);
        $this->assertSame(8.07, $result->widthInches);
        // Ширина 205 мм — диски от 5,5 до 7,5 дюйма.
        $this->assertSame(5.5, $result->rimWidthMin);
        $this->assertSame(7.5, $result->rimWidthMax);
    }

    public function test_similar_size_is_within_three_percent(): void
    {
        // 205/55 R16 → 215/55 R16: диаметр +11 мм (+1,74 %).
        $result = $this->calculator()->compare(new TireComparisonInput(
            new TireSizeInput(205, 55, 16),
            new TireSizeInput(215, 55, 16),
        ));

        $this->assertSame(11.0, $result->diameterDiff);
        $this->assertSame(1.74, $result->diameterDiffPercent);
        $this->assertSame(5.5, $result->clearanceDiff);
        $this->assertSame(101.74, $result->realSpeedAt100);
        $this->assertSame(1.74, $result->speedometerErrorPercent);
        $this->assertSame(10.0, $result->widthDiff);
        $this->assertTrue($result->acceptable);
        $this->assertSame(642.9, $result->new->outerDiameter);
        $this->assertSame(5.5, $result->new->rimWidthMin);
    }

    public function test_taller_tire_exceeds_three_percent(): void
    {
        // 205/55 R16 → 215/60 R16: диаметр +32,5 мм (+5,14 %).
        $result = $this->calculator()->compare(new TireComparisonInput(
            new TireSizeInput(205, 55, 16),
            new TireSizeInput(215, 60, 16),
        ));

        $this->assertSame(32.5, $result->diameterDiff);
        $this->assertSame(5.14, $result->diameterDiffPercent);
        $this->assertSame(16.25, $result->clearanceDiff);
        $this->assertSame(105.14, $result->realSpeedAt100);
        $this->assertFalse($result->acceptable);
        $this->assertSame(2087.27, $result->new->circumference);
        $this->assertSame(479, $result->new->revsPerKm);
    }

    public function test_smaller_tire_shows_negative_diff_and_lower_speed(): void
    {
        // 205/55 R16 → 195/60 R16: диаметр +8,5 мм (+1,35 %), ширина −10 мм.
        $result = $this->calculator()->compare(new TireComparisonInput(
            new TireSizeInput(205, 55, 16),
            new TireSizeInput(195, 60, 16),
        ));

        $this->assertSame(8.5, $result->diameterDiff);
        $this->assertSame(1.35, $result->diameterDiffPercent);
        $this->assertSame(-10.0, $result->widthDiff);
        $this->assertSame(101.35, $result->realSpeedAt100);
        $this->assertTrue($result->acceptable);
        // 195 мм — диски от 5,0 до 7,0 дюйма.
        $this->assertSame(5.0, $result->new->rimWidthMin);
        $this->assertSame(7.0, $result->new->rimWidthMax);
    }

    public function test_equal_sizes_have_zero_diff(): void
    {
        $result = $this->calculator()->compare(new TireComparisonInput(
            new TireSizeInput(205, 55, 16),
            new TireSizeInput(205, 55, 16),
        ));

        $this->assertSame(0.0, $result->diameterDiff);
        $this->assertSame(0.0, $result->diameterDiffPercent);
        $this->assertSame(100.0, $result->realSpeedAt100);
        $this->assertTrue($result->acceptable);
    }

    public function test_low_profile_and_large_rim(): void
    {
        // 225/45 R17 → 225/50 R17: диаметр +22,5 мм (+3,55 %) — уже за пределами 3 %.
        $result = $this->calculator()->compare(new TireComparisonInput(
            new TireSizeInput(225, 45, 17),
            new TireSizeInput(225, 50, 17),
        ));

        $this->assertSame(634.3, $result->stock->outerDiameter);
        $this->assertSame(656.8, $result->new->outerDiameter);
        $this->assertSame(3.55, $result->diameterDiffPercent);
        $this->assertFalse($result->acceptable);
        $this->assertSame(0.0, $result->widthDiff);
    }

    public function test_width_out_of_range_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TireSizeInput(50, 55, 16);
    }

    public function test_aspect_out_of_range_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TireSizeInput(205, 150, 16);
    }

    public function test_diameter_out_of_range_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TireSizeInput(205, 55, 30);
    }
}
