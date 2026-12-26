<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

use InvalidArgumentException;

/**
 * Данные для расчёта автокредита.
 */
final readonly class CreditInput
{
    public const ANNUITY = 'annuity';

    public const DIFFERENTIATED = 'differentiated';

    /**
     * @param float  $price          Стоимость автомобиля, ₽
     * @param float  $advancePercent Первоначальный взнос, % от стоимости
     * @param int    $termMonths     Срок кредита, месяцев
     * @param float  $rate           Ставка, % годовых
     * @param string $type           Тип платежей: аннуитетный или дифференцированный
     */
    public function __construct(
        public float $price,
        public float $advancePercent,
        public int $termMonths,
        public float $rate,
        public string $type = self::ANNUITY,
    ) {
        if ($price <= 0) {
            throw new InvalidArgumentException('Стоимость автомобиля должна быть больше нуля.');
        }

        if ($advancePercent < 0 || $advancePercent > 90) {
            throw new InvalidArgumentException('Первоначальный взнос — от 0 до 90 %.');
        }

        if ($termMonths < 6 || $termMonths > 120) {
            throw new InvalidArgumentException('Срок кредита — от 6 до 120 месяцев.');
        }

        if ($rate < 0 || $rate > 60) {
            throw new InvalidArgumentException('Ставка — от 0 до 60 % годовых.');
        }

        if (! in_array($type, [self::ANNUITY, self::DIFFERENTIATED], true)) {
            throw new InvalidArgumentException('Неизвестный тип платежей: ' . $type);
        }
    }
}
