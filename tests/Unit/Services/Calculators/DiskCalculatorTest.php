<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Calculators;

use App\DTO\Calculators\DiskComparisonInput;
use App\DTO\Calculators\DiskSizeInput;
use App\Services\Calculators\DiskCalculator;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Калькулятор дисков: смещение колеса при смене ширины и вылета, колея,
 * проверка разболтовки (PCD) и центрального отверстия (DIA), подбор ширины шин.
 */
class DiskCalculatorTest extends TestCase
{
    private function calculator(): DiskCalculator
    {
        return new DiskCalculator();
    }

    private function stock(float $j = 6.5, float $et = 45, float $d = 16, int $holes = 5, float $pcd = 114.3, float $dia = 60.1): DiskSizeInput
    {
        return new DiskSizeInput($j, $et, $d, $holes, $pcd, $dia);
    }

    public function test_wider_disk_with_same_offset_shifts_both_edges_outward(): void
    {
        // 6,5J ET45 → 7,0J ET45: обод шире на 12,7 мм, кромки расходятся на 6,35 мм.
        $result = $this->calculator()->compare(new DiskComparisonInput(
            $this->stock(),
            new DiskSizeInput(7.0, 45, 16, 5, 114.3, 60.1),
        ));

        $this->assertSame(165.1, $result->stockWidthMm);
        $this->assertSame(177.8, $result->newWidthMm);
        $this->assertSame(12.7, $result->widthDiffMm);
        $this->assertSame(6.35, $result->outerShiftMm);
        $this->assertSame(6.35, $result->innerShiftMm);
        $this->assertSame(12.7, $result->trackChangeMm);
        $this->assertTrue($result->pcdMatches);
        $this->assertSame(0.0, $result->diaGapMm);
        $this->assertTrue($result->diaFits);
        $this->assertTrue($result->shiftsWithinLimit);
        $this->assertTrue($result->acceptable);
        $this->assertSame('ok', $result->verdict);
        // Для диска 7,0J подходят шины 195–255 мм.
        $this->assertSame(195, $result->tireWidthMin);
        $this->assertSame(255, $result->tireWidthMax);
    }

    public function test_wide_disk_with_small_offset_exceeds_limits(): void
    {
        // 6,5J ET45 → 8,0J ET30: наружная кромка +34,05 мм, внутренняя +4,05 мм.
        $result = $this->calculator()->compare(new DiskComparisonInput(
            $this->stock(),
            new DiskSizeInput(8.0, 30, 16, 5, 114.3, 60.1),
        ));

        $this->assertSame(38.1, $result->widthDiffMm);
        $this->assertSame(34.05, $result->outerShiftMm);
        $this->assertSame(4.05, $result->innerShiftMm);
        $this->assertSame(68.1, $result->trackChangeMm);
        $this->assertFalse($result->shiftsWithinLimit);
        $this->assertFalse($result->acceptable);
        $this->assertSame('warn', $result->verdict);
        $this->assertSame(225, $result->tireWidthMin);
        $this->assertSame(295, $result->tireWidthMax);
    }

    public function test_smaller_offset_at_limit_is_still_acceptable(): void
    {
        // Та же ширина, ET 45 → 35: наружу ровно 10 мм — на границе допуска.
        $result = $this->calculator()->compare(new DiskComparisonInput(
            $this->stock(),
            new DiskSizeInput(6.5, 35, 16, 5, 114.3, 60.1),
        ));

        $this->assertSame(0.0, $result->widthDiffMm);
        $this->assertSame(10.0, $result->outerShiftMm);
        $this->assertSame(-10.0, $result->innerShiftMm);
        $this->assertSame(20.0, $result->trackChangeMm);
        $this->assertTrue($result->shiftsWithinLimit);
        $this->assertSame('ok', $result->verdict);
    }

    public function test_pcd_mismatch_fails(): void
    {
        $result = $this->calculator()->compare(new DiskComparisonInput(
            $this->stock(),
            new DiskSizeInput(6.5, 45, 16, 5, 120.0, 60.1),
        ));

        $this->assertFalse($result->pcdMatches);
        $this->assertFalse($result->acceptable);
        $this->assertSame('fail', $result->verdict);
        $this->assertSame('5×120', $result->new->pcdLabel());
        $this->assertSame('5×114,3', $result->stock->pcdLabel());
    }

    public function test_center_bore_smaller_than_hub_fails(): void
    {
        $result = $this->calculator()->compare(new DiskComparisonInput(
            $this->stock(),
            new DiskSizeInput(6.5, 45, 16, 5, 114.3, 56.1),
        ));

        $this->assertSame(-4.0, $result->diaGapMm);
        $this->assertFalse($result->diaFits);
        $this->assertFalse($result->acceptable);
        $this->assertSame('fail', $result->verdict);
    }

    public function test_larger_center_bore_is_acceptable_but_needs_rings(): void
    {
        $result = $this->calculator()->compare(new DiskComparisonInput(
            $this->stock(),
            new DiskSizeInput(6.5, 45, 16, 5, 114.3, 66.1),
        ));

        $this->assertSame(6.0, $result->diaGapMm);
        $this->assertTrue($result->diaFits);
        $this->assertTrue($result->acceptable);
        $this->assertSame('ok', $result->verdict);
    }

    public function test_diameter_change_does_not_change_offsets(): void
    {
        // 6,5J ET45 16″ → 7,5J ET40 17″ DIA 66,1: диаметр не влияет на вылет.
        $result = $this->calculator()->compare(new DiskComparisonInput(
            $this->stock(),
            new DiskSizeInput(7.5, 40, 17, 5, 114.3, 66.1),
        ));

        $this->assertSame(25.4, $result->widthDiffMm);
        $this->assertSame(17.7, $result->outerShiftMm);
        $this->assertSame(7.7, $result->innerShiftMm);
        $this->assertSame(35.4, $result->trackChangeMm);
        $this->assertSame('warn', $result->verdict);
        $this->assertSame(205, $result->tireWidthMin);
        $this->assertSame(275, $result->tireWidthMax);
    }

    public function test_identical_disks_have_zero_shift(): void
    {
        $result = $this->calculator()->compare(new DiskComparisonInput($this->stock(), $this->stock()));

        $this->assertSame(0.0, $result->widthDiffMm);
        $this->assertSame(0.0, $result->outerShiftMm);
        $this->assertSame(0.0, $result->innerShiftMm);
        $this->assertSame(0.0, $result->trackChangeMm);
        $this->assertSame('ok', $result->verdict);
    }

    public function test_validation_rejects_wrong_geometry(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DiskSizeInput(2.0, 45, 16, 5, 114.3, 60.1);
    }

    public function test_validation_rejects_wrong_pcd(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DiskSizeInput(6.5, 45, 16, 10, 114.3, 60.1);
    }

    public function test_validation_rejects_wrong_offset(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DiskSizeInput(6.5, 200, 16, 5, 114.3, 60.1);
    }
}
