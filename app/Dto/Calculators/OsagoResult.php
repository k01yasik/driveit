<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

/**
 * Результат расчёта ОСАГО: диапазон стоимости полиса и коэффициенты.
 */
final readonly class OsagoResult
{
    public function __construct(
        public string $regionName,
        public string $territoryName,
        public float $kt,
        public string $kbmClass,
        public float $kbm,
        public float $kvs,
        public bool $kvsApplied,
        public float $ko,
        public float $km,
        public float $ks,
        public int $baseMin,
        public int $baseMax,
        public int $min,
        public int $max,
        public bool $restricted,
    ) {
    }
}
