<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

use InvalidArgumentException;

/**
 * Данные для расчёта лизинга автомобиля.
 */
final readonly class LeaseInput
{
    /**
     * @param float $price          Стоимость предмета лизинга, ₽
     * @param float $advancePercent Аванс, % от стоимости
     * @param int   $termMonths     Срок договора, месяцев
     * @param float $rate           Ставка финансирования, % годовых
     * @param float $buyoutPercent  Выкупная стоимость, % от стоимости
     */
    public function __construct(
        public float $price,
        public float $advancePercent,
        public int $termMonths,
        public float $rate,
        public float $buyoutPercent = 0.0,
    ) {
        if ($price <= 0) {
            throw new InvalidArgumentException('Стоимость автомобиля должна быть больше нуля.');
        }

        if ($advancePercent < 0 || $advancePercent > 90) {
            throw new InvalidArgumentException('Аванс — от 0 до 90 %.');
        }

        if ($termMonths < 6 || $termMonths > 120) {
            throw new InvalidArgumentException('Срок договора — от 6 до 120 месяцев.');
        }

        if ($rate < 0 || $rate > 60) {
            throw new InvalidArgumentException('Ставка — от 0 до 60 % годовых.');
        }

        if ($buyoutPercent < 0 || $buyoutPercent > 60) {
            throw new InvalidArgumentException('Выкупная стоимость — от 0 до 60 %.');
        }

        if ($advancePercent + $buyoutPercent > 100) {
            throw new InvalidArgumentException('Аванс и выкуп в сумме не могут превышать стоимость автомобиля.');
        }
    }
}
