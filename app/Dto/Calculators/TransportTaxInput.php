<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

use InvalidArgumentException;

/**
 * Данные для расчёта транспортного налога на легковой автомобиль.
 */
final readonly class TransportTaxInput
{
    /**
     * @param string $regionCode Код региона РФ («77» — Москва, «99» — Сириус)
     * @param float  $powerHp    Мощность двигателя, л. с.
     * @param int    $months     Полных месяцев владения в налоговом периоде (1–12)
     * @param float  $multiplier Повышающий коэффициент: 1 или 3 (автомобиль из перечня Минпромторга)
     */
    public function __construct(
        public string $regionCode,
        public float $powerHp,
        public int $months = 12,
        public float $multiplier = 1.0,
    ) {
        if ($powerHp <= 0) {
            throw new InvalidArgumentException('Мощность должна быть больше нуля.');
        }

        if ($months < 1 || $months > 12) {
            throw new InvalidArgumentException('Число месяцев владения — от 1 до 12.');
        }

        if (! in_array($multiplier, [1.0, 3.0], true)) {
            throw new InvalidArgumentException('Повышающий коэффициент — 1 или 3.');
        }
    }
}
