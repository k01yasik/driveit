<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

use InvalidArgumentException;

/**
 * Данные для расчёта фактического расхода по заправке: пройденный путь, залитое топливо и его цена.
 */
final readonly class FuelActualInput
{
    /**
     * @param float $distance Пройденный путь, км
     * @param float $liters   Залито топлива, л
     * @param float $price    Цена топлива, ₽/л
     */
    public function __construct(
        public float $distance,
        public float $liters,
        public float $price,
    ) {
        if ($distance < 1 || $distance > 100000) {
            throw new InvalidArgumentException('Пройденный путь — от 1 до 100 000 км.');
        }

        if ($liters < 0.1 || $liters > 1000) {
            throw new InvalidArgumentException('Объём топлива — от 0,1 до 1000 л.');
        }

        if ($price < 1 || $price > 1000) {
            throw new InvalidArgumentException('Цена топлива — от 1 до 1000 ₽/л.');
        }
    }
}
