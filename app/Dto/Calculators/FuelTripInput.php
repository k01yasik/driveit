<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

use InvalidArgumentException;

/**
 * Данные для расчёта стоимости поездки: расход, цена топлива и расстояние.
 */
final readonly class FuelTripInput
{
    /**
     * @param float $consumption Расход топлива, л/100 км
     * @param float $price       Цена топлива, ₽/л
     * @param float $distance    Расстояние, км
     */
    public function __construct(
        public float $consumption,
        public float $price,
        public float $distance,
    ) {
        if ($consumption < 0.1 || $consumption > 100) {
            throw new InvalidArgumentException('Расход топлива — от 0,1 до 100 л/100 км.');
        }

        if ($price < 1 || $price > 1000) {
            throw new InvalidArgumentException('Цена топлива — от 1 до 1000 ₽/л.');
        }

        if ($distance < 1 || $distance > 100000) {
            throw new InvalidArgumentException('Расстояние — от 1 до 100 000 км.');
        }
    }
}
