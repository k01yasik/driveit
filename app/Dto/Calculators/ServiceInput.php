<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

use InvalidArgumentException;

/**
 * Данные для расчёта стоимости технического обслуживания.
 */
final readonly class ServiceInput
{
    /**
     * @param float $intervalKm    Интервал планового ТО, км
     * @param float $serviceCost   Стоимость одного ТО, ₽
     * @param float $annualKm      Годовой пробег, км
     * @param int   $years         Срок владения, лет
     * @param float $extraPerYear  Внеплановый ремонт и расходники, ₽/год
     */
    public function __construct(
        public float $intervalKm,
        public float $serviceCost,
        public float $annualKm,
        public int $years,
        public float $extraPerYear = 0.0,
    ) {
        if ($intervalKm < 1000 || $intervalKm > 50000) {
            throw new InvalidArgumentException('Интервал ТО — от 1 000 до 50 000 км.');
        }

        if ($serviceCost < 1000 || $serviceCost > 1000000) {
            throw new InvalidArgumentException('Стоимость одного ТО — от 1 000 до 1 000 000 ₽.');
        }

        if ($annualKm < 1000 || $annualKm > 200000) {
            throw new InvalidArgumentException('Годовой пробег — от 1 000 до 200 000 км.');
        }

        if ($years < 1 || $years > 20) {
            throw new InvalidArgumentException('Срок владения — от 1 до 20 лет.');
        }

        if ($extraPerYear < 0 || $extraPerYear > 5000000) {
            throw new InvalidArgumentException('Внеплановый ремонт — от 0 до 5 000 000 ₽ в год.');
        }
    }
}
