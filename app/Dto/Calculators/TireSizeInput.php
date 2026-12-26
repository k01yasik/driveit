<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

use InvalidArgumentException;

/**
 * Размер шины в маркировке «205/55 R16»: ширина (мм), профиль (%) и посадочный диаметр (дюймы).
 */
final readonly class TireSizeInput
{
    /**
     * @param float $width    Ширина профиля, мм
     * @param float $aspect   Высота профиля, % от ширины
     * @param float $diameter Посадочный диаметр, дюймы
     */
    public function __construct(
        public float $width,
        public float $aspect,
        public float $diameter,
    ) {
        if ($width < 100 || $width > 400) {
            throw new InvalidArgumentException('Ширина шины — от 100 до 400 мм.');
        }

        if ($aspect < 20 || $aspect > 100) {
            throw new InvalidArgumentException('Высота профиля — от 20 до 100 %.');
        }

        if ($diameter < 12 || $diameter > 24) {
            throw new InvalidArgumentException('Диаметр диска — от 12 до 24 дюймов.');
        }
    }

    public function label(): string
    {
        $aspect = rtrim(rtrim(number_format($this->aspect, 1, ',', ''), '0'), ',');
        $diameter = rtrim(rtrim(number_format($this->diameter, 1, ',', ''), '0'), ',');

        return rtrim(rtrim(number_format($this->width, 1, ',', ''), '0'), ',') . '/' . $aspect . ' R' . $diameter;
    }
}
