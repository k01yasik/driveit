<?php

declare(strict_types=1);

namespace App\DTO\Calculators;

use InvalidArgumentException;

/**
 * Параметры диска: ширина обода (J), вылет (ET), диаметр, разболтовка (PCD) и центральное отверстие (DIA).
 */
final readonly class DiskSizeInput
{
    /**
     * @param float $widthJ     Ширина обода, дюймы (например, 6.5)
     * @param float $et         Вылет ET, мм
     * @param float $diameter   Диаметр диска, дюймы
     * @param int   $pcdHoles   Количество отверстий разболтовки
     * @param float $pcdCircle  Диаметр окружности разболтовки, мм (например, 114.3)
     * @param float $centerBore Диаметр центрального отверстия, мм
     */
    public function __construct(
        public float $widthJ,
        public float $et,
        public float $diameter,
        public int $pcdHoles,
        public float $pcdCircle,
        public float $centerBore,
    ) {
        if ($widthJ < 3.5 || $widthJ > 14.0) {
            throw new InvalidArgumentException('Ширина диска — от 3,5 до 14 дюймов.');
        }

        if ($et < -80 || $et > 120) {
            throw new InvalidArgumentException('Вылет ET — от −80 до +120 мм.');
        }

        if ($diameter < 12 || $diameter > 24) {
            throw new InvalidArgumentException('Диаметр диска — от 12 до 24 дюймов.');
        }

        if ($pcdHoles < 3 || $pcdHoles > 8) {
            throw new InvalidArgumentException('Число отверстий разболтовки — от 3 до 8.');
        }

        if ($pcdCircle < 90 || $pcdCircle > 180) {
            throw new InvalidArgumentException('Диаметр окружности разболтовки — от 90 до 180 мм.');
        }

        if ($centerBore < 40 || $centerBore > 130) {
            throw new InvalidArgumentException('Центральное отверстие — от 40 до 130 мм.');
        }
    }

    public function pcdLabel(): string
    {
        return $this->pcdHoles . '×' . self::trim($this->pcdCircle);
    }

    private static function trim(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',');
    }
}
