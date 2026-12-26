<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

/**
 * Результат сравнения дисков: смещения колеса, колея, проверка разболтовки и центрального отверстия.
 */
final readonly class DiskComparisonResult
{
    public function __construct(
        public DiskSizeInput $stock,
        public DiskSizeInput $new,
        public float $stockWidthMm,
        public float $newWidthMm,
        public float $widthDiffMm,
        public float $outerShiftMm,
        public float $innerShiftMm,
        public float $trackChangeMm,
        public bool $pcdMatches,
        public float $diaGapMm,
        public bool $diaFits,
        public bool $shiftsWithinLimit,
        public bool $acceptable,
        public string $verdict,
        public int $tireWidthMin,
        public int $tireWidthMax,
    ) {
    }
}
