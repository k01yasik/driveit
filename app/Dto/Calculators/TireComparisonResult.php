<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

/**
 * Сравнение нового размера шины со штатным.
 */
final readonly class TireComparisonResult
{
    public function __construct(
        public TireSizeResult $stock,
        public TireSizeResult $new,
        public float $diameterDiff,
        public float $diameterDiffPercent,
        public float $clearanceDiff,
        public float $speedometerErrorPercent,
        public float $realSpeedAt100,
        public float $widthDiff,
        public bool $acceptable,
    ) {
    }
}
