<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

/**
 * Геометрия шины одного размера.
 */
final readonly class TireSizeResult
{
    public function __construct(
        public float $width,
        public float $aspect,
        public float $diameter,
        public float $sidewall,
        public float $rimDiameter,
        public float $outerDiameter,
        public float $circumference,
        public int $revsPerKm,
        public float $widthInches,
        public float $rimWidthMin,
        public float $rimWidthMax,
    ) {
    }
}
