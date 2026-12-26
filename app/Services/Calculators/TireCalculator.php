<?php

declare(strict_types=1);

namespace App\Services\Calculators;

use App\DTO\Calculators\TireComparisonInput;
use App\DTO\Calculators\TireComparisonResult;
use App\DTO\Calculators\TireSizeInput;
use App\DTO\Calculators\TireSizeResult;
use InvalidArgumentException;

/**
 * Шинный калькулятор: геометрия размера «205/55 R16» и сравнение двух размеров.
 *
 * Внешний диаметр = диаметр диска (дюймы × 25,4) + 2 × высота профиля (мм),
 * где высота профиля = ширина × профиль / 100.
 */
final class TireCalculator
{
    private const MM_PER_INCH = 25.4;

    public function size(TireSizeInput $input): TireSizeResult
    {
        $sidewall = $input->width * $input->aspect / 100;
        $rimDiameter = $input->diameter * self::MM_PER_INCH;
        $outerDiameter = $rimDiameter + 2 * $sidewall;
        $circumference = M_PI * $outerDiameter;
        [$rimWidthMin, $rimWidthMax] = $this->rimWidthRange($input->width);

        return new TireSizeResult(
            width: $input->width,
            aspect: $input->aspect,
            diameter: $input->diameter,
            sidewall: round($sidewall, 2),
            rimDiameter: round($rimDiameter, 2),
            outerDiameter: round($outerDiameter, 2),
            circumference: round($circumference, 2),
            revsPerKm: (int) round(1_000_000 / $circumference),
            widthInches: round($input->width / self::MM_PER_INCH, 2),
            rimWidthMin: $rimWidthMin,
            rimWidthMax: $rimWidthMax,
        );
    }

    public function compare(TireComparisonInput $input): TireComparisonResult
    {
        $stock = $this->size($input->stock);
        $new = $this->size($input->new);
        $maxDeviation = (float) config('calculators.tires.max_diameter_deviation_percent', 3.0);

        $diameterDiff = round($new->outerDiameter - $stock->outerDiameter, 2);
        $diameterDiffPercent = round($diameterDiff / $stock->outerDiameter * 100, 2);
        $ratio = $new->outerDiameter / $stock->outerDiameter;

        return new TireComparisonResult(
            stock: $stock,
            new: $new,
            diameterDiff: $diameterDiff,
            diameterDiffPercent: $diameterDiffPercent,
            clearanceDiff: round($diameterDiff / 2, 2),
            speedometerErrorPercent: round(($ratio - 1) * 100, 2),
            realSpeedAt100: round(100 * $ratio, 2),
            widthDiff: round($new->width - $stock->width, 2),
            acceptable: abs($diameterDiffPercent) <= $maxDeviation,
        );
    }

    /**
     * @return array{0: float, 1: float}
     */
    private function rimWidthRange(float $width): array
    {
        foreach ((array) config('calculators.tires.rim_width_ranges') as $band) {
            if ($width <= (float) $band['max_width']) {
                return [(float) $band['min'], (float) $band['max']];
            }
        }

        throw new InvalidArgumentException('Нет данных о ширине диска для шины ' . $width . ' мм.');
    }
}
