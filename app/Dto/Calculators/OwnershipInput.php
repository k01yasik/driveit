<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

use InvalidArgumentException;

/**
 * Данные для расчёта стоимости владения автомобилем.
 */
final readonly class OwnershipInput
{
    /**
     * @param float $price            Цена покупки, ₽
     * @param int   $years            Срок владения, лет
     * @param float $annualKm         Годовой пробег, км
     * @param float $consumption      Расход топлива, л/100 км
     * @param float $fuelPrice        Цена топлива, ₽/л
     * @param float $residualPercent  Остаточная стоимость после продажи, % от цены покупки
     * @param float $insurancePerYear Страховка (ОСАГО и КАСКО), ₽/год
     * @param float $servicePerYear   ТО и ремонт, ₽/год
     * @param float $otherPerYear     Прочие расходы (налог, шины, мойка, парковка), ₽/год
     */
    public function __construct(
        public float $price,
        public int $years,
        public float $annualKm,
        public float $consumption,
        public float $fuelPrice,
        public float $residualPercent,
        public float $insurancePerYear = 0.0,
        public float $servicePerYear = 0.0,
        public float $otherPerYear = 0.0,
    ) {
        if ($price < 100000 || $price > 100000000) {
            throw new InvalidArgumentException('Цена автомобиля — от 100 000 до 100 000 000 ₽.');
        }

        if ($years < 1 || $years > 20) {
            throw new InvalidArgumentException('Срок владения — от 1 до 20 лет.');
        }

        if ($annualKm < 1000 || $annualKm > 200000) {
            throw new InvalidArgumentException('Годовой пробег — от 1 000 до 200 000 км.');
        }

        if ($consumption < 0.1 || $consumption > 100) {
            throw new InvalidArgumentException('Расход топлива — от 0,1 до 100 л/100 км.');
        }

        if ($fuelPrice < 1 || $fuelPrice > 1000) {
            throw new InvalidArgumentException('Цена топлива — от 1 до 1000 ₽/л.');
        }

        if ($residualPercent < 0 || $residualPercent > 100) {
            throw new InvalidArgumentException('Остаточная стоимость — от 0 до 100 %.');
        }

        foreach (['Страховка' => $insurancePerYear, 'ТО и ремонт' => $servicePerYear, 'Прочие расходы' => $otherPerYear] as $name => $value) {
            if ($value < 0 || $value > 5000000) {
                throw new InvalidArgumentException($name . ' — от 0 до 5 000 000 ₽ в год.');
            }
        }
    }
}
