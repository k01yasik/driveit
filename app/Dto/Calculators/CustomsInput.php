<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

use InvalidArgumentException;

/**
 * Данные для расчёта таможенных платежей при ввозе легкового автомобиля.
 */
final readonly class CustomsInput
{
    public const IMPORTER_PERSONAL = 'personal';
    public const IMPORTER_COMMERCIAL = 'commercial';

    public const ENGINE_PETROL = 'petrol';
    public const ENGINE_DIESEL = 'diesel';
    public const ENGINE_EV = 'ev';

    public const AGE_LT3 = 'lt3';
    public const AGE_3_TO_5 = '3to5';
    public const AGE_5_TO_7 = '5to7';
    public const AGE_GT7 = 'gt7';

    /**
     * @param string $importer  personal — физлицо для личного пользования; commercial — юрлицо/перепродажа
     * @param string $engine    petrol, diesel или ev (электромобиль, последовательный гибрид)
     * @param string $age       lt3, 3to5, 5to7, gt7
     * @param int    $volumeCc  Рабочий объём двигателя, см³ (для электро — 0)
     * @param float  $powerKw   Мощность для шкалы утильсбора, кВт
     * @param float  $powerHp   Мощность для акциза, л. с.
     * @param float  $priceRub  Таможенная стоимость, ₽
     * @param float  $priceEur  Таможенная стоимость, €
     * @param float  $eurRate   Курс евро, ₽ за 1 €
     */
    public function __construct(
        public string $importer,
        public string $engine,
        public string $age,
        public int $volumeCc,
        public float $powerKw,
        public float $powerHp,
        public float $priceRub,
        public float $priceEur,
        public float $eurRate,
    ) {
        if (! in_array($importer, [self::IMPORTER_PERSONAL, self::IMPORTER_COMMERCIAL], true)) {
            throw new InvalidArgumentException('Неизвестный порядок ввоза: ' . $importer);
        }

        if (! in_array($engine, [self::ENGINE_PETROL, self::ENGINE_DIESEL, self::ENGINE_EV], true)) {
            throw new InvalidArgumentException('Неизвестный тип двигателя: ' . $engine);
        }

        if (! in_array($age, [self::AGE_LT3, self::AGE_3_TO_5, self::AGE_5_TO_7, self::AGE_GT7], true)) {
            throw new InvalidArgumentException('Неизвестный возраст автомобиля: ' . $age);
        }

        if ($engine !== self::ENGINE_EV && $volumeCc <= 0) {
            throw new InvalidArgumentException('Для автомобиля с ДВС укажите рабочий объём двигателя.');
        }

        if ($powerKw <= 0 || $powerHp <= 0) {
            throw new InvalidArgumentException('Мощность должна быть больше нуля.');
        }

        if ($priceRub <= 0 || $priceEur <= 0) {
            throw new InvalidArgumentException('Стоимость автомобиля должна быть больше нуля.');
        }

        if ($eurRate <= 0) {
            throw new InvalidArgumentException('Курс евро должен быть больше нуля.');
        }
    }

    public function isPersonal(): bool
    {
        return $this->importer === self::IMPORTER_PERSONAL;
    }

    public function isEv(): bool
    {
        return $this->engine === self::ENGINE_EV;
    }

    public function isNew(): bool
    {
        return $this->age === self::AGE_LT3;
    }
}
