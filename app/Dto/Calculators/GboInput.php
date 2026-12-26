<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

use InvalidArgumentException;

/**
 * Данные для расчёта окупаемости ГБО.
 */
final readonly class GboInput
{
    /**
     * @param float $consumptionPetrol Расход бензина, л/100 км
     * @param float $pricePetrol       Цена бензина, ₽/л
     * @param float $consumptionGas    Расход газа, л/100 км
     * @param float $priceGas          Цена газа, ₽/л
     * @param float $installCost       Стоимость установки ГБО, ₽
     * @param float $annualKm          Годовой пробег, км
     * @param float $servicePerYear    Обслуживание ГБО (фильтры, освидетельствование баллона), ₽/год
     * @param int   $years             Срок владения, лет
     */
    public function __construct(
        public float $consumptionPetrol,
        public float $pricePetrol,
        public float $consumptionGas,
        public float $priceGas,
        public float $installCost,
        public float $annualKm,
        public float $servicePerYear = 0.0,
        public int $years = 5,
    ) {
        if ($consumptionPetrol < 1 || $consumptionPetrol > 60) {
            throw new InvalidArgumentException('Расход бензина — от 1 до 60 л/100 км.');
        }

        if ($consumptionGas < 1 || $consumptionGas > 80) {
            throw new InvalidArgumentException('Расход газа — от 1 до 80 л/100 км.');
        }

        if ($pricePetrol < 1 || $pricePetrol > 300) {
            throw new InvalidArgumentException('Цена бензина — от 1 до 300 ₽/л.');
        }

        if ($priceGas < 1 || $priceGas > 300) {
            throw new InvalidArgumentException('Цена газа — от 1 до 300 ₽/л.');
        }

        if ($installCost < 10000 || $installCost > 1000000) {
            throw new InvalidArgumentException('Стоимость установки — от 10 000 до 1 000 000 ₽.');
        }

        if ($annualKm < 1000 || $annualKm > 200000) {
            throw new InvalidArgumentException('Годовой пробег — от 1 000 до 200 000 км.');
        }

        if ($servicePerYear < 0 || $servicePerYear > 1000000) {
            throw new InvalidArgumentException('Обслуживание ГБО — от 0 до 1 000 000 ₽ в год.');
        }

        if ($years < 1 || $years > 20) {
            throw new InvalidArgumentException('Срок владения — от 1 до 20 лет.');
        }
    }
}
