<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

/**
 * Сравнение штатного и нового дисков.
 */
final readonly class DiskComparisonInput
{
    public function __construct(
        public DiskSizeInput $stock,
        public DiskSizeInput $new,
    ) {
    }
}
