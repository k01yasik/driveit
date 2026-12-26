<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

use InvalidArgumentException;

/**
 * Данные для расчёта утилизационного сбора по легковому автомобилю категории M1.
 */
final readonly class UtilizationInput
{
    public const ENGINE_ICE = 'ice';
    public const ENGINE_EV = 'ev';

    /**
     * @param string $engine   ENGINE_ICE (ДВС, параллельный гибрид) или ENGINE_EV (электро, последовательный гибрид)
     * @param int    $volumeCc Рабочий объём двигателя, см³ (для электро — 0)
     * @param float  $powerKw  Мощность, кВт: для ДВС — мощность двигателя, для электро — 30-минутная мощность
     * @param bool   $isNew    С даты выпуска прошло не более 3 лет
     * @param bool   $personal Ввоз физлицом для личного пользования (льготные коэффициенты 0,17/0,26)
     */
    public function __construct(
        public string $engine,
        public int $volumeCc,
        public float $powerKw,
        public bool $isNew,
        public bool $personal,
    ) {
        if (! in_array($engine, [self::ENGINE_ICE, self::ENGINE_EV], true)) {
            throw new InvalidArgumentException('Неизвестный тип двигателя: ' . $engine);
        }

        if ($powerKw <= 0) {
            throw new InvalidArgumentException('Мощность должна быть больше нуля.');
        }

        if ($engine === self::ENGINE_ICE && $volumeCc <= 0) {
            throw new InvalidArgumentException('Для автомобиля с ДВС укажите рабочий объём двигателя.');
        }
    }
}
