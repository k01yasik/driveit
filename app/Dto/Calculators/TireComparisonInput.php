<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

/**
 * Сравнение штатного и нового размеров шин.
 */
final readonly class TireComparisonInput
{
    public function __construct(
        public TireSizeInput $stock,
        public TireSizeInput $new,
    ) {
    }
}
