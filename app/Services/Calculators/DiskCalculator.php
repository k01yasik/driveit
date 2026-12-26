<?php

declare(strict_types=1);

namespace App\Services\Calculators;

use App\DTO\Calculators\DiskComparisonInput;
use App\DTO\Calculators\DiskComparisonResult;
use InvalidArgumentException;

/**
 * Калькулятор дисков: смещение колеса при смене ширины обода и вылета,
 * изменение колеи, проверка разболтовки (PCD) и центрального отверстия (DIA),
 * подбор допустимой ширины шин под новый диск.
 */
final class DiskCalculator
{
    private const MM_PER_INCH = 25.4;

    public function compare(DiskComparisonInput $input): DiskComparisonResult
    {
        $config = config('calculators.disks');
        $stockWidthMm = $input->stock->widthJ * self::MM_PER_INCH;
        $newWidthMm = $input->new->widthJ * self::MM_PER_INCH;
        $widthDiffMm = $newWidthMm - $stockWidthMm;
        $etDiff = $input->new->et - $input->stock->et;

        // «+» у наружной кромки — наружу, у внутренней — внутрь (к подвеске).
        $outerShiftMm = $widthDiffMm / 2 - $etDiff;
        $innerShiftMm = $widthDiffMm / 2 + $etDiff;

        $pcdMatches = $input->stock->pcdHoles === $input->new->pcdHoles
            && abs($input->stock->pcdCircle - $input->new->pcdCircle) < 0.05;
        $diaGapMm = $input->new->centerBore - $input->stock->centerBore;
        $diaFits = $diaGapMm >= 0;

        $shiftsWithinLimit = abs($outerShiftMm) <= (float) $config['max_outer_shift_mm']
            && abs($innerShiftMm) <= (float) $config['max_inner_shift_mm'];
        $acceptable = $pcdMatches && $diaFits && $shiftsWithinLimit;

        $verdict = match (true) {
            ! $pcdMatches || ! $diaFits => 'fail',
            ! $shiftsWithinLimit => 'warn',
            default => 'ok',
        };

        [$tireMin, $tireMax] = $this->tireWidths($input->new->widthJ);

        return new DiskComparisonResult(
            stock: $input->stock,
            new: $input->new,
            stockWidthMm: round($stockWidthMm, 1),
            newWidthMm: round($newWidthMm, 1),
            widthDiffMm: round($widthDiffMm, 1),
            outerShiftMm: round($outerShiftMm, 2),
            innerShiftMm: round($innerShiftMm, 2),
            trackChangeMm: round(2 * $outerShiftMm, 1),
            pcdMatches: $pcdMatches,
            diaGapMm: round($diaGapMm, 1),
            diaFits: $diaFits,
            shiftsWithinLimit: $shiftsWithinLimit,
            acceptable: $acceptable,
            verdict: $verdict,
            tireWidthMin: $tireMin,
            tireWidthMax: $tireMax,
        );
    }

    /**
     * Диапазон стандартных ширин шин (мм), допустимых для обода заданной ширины (J).
     *
     * @return array{0: int, 1: int}
     */
    private function tireWidths(float $widthJ): array
    {
        $config = config('calculators.disks');
        $ranges = (array) config('calculators.tires.rim_width_ranges');

        $allowed = [];
        for ($width = (int) $config['tire_width_min']; $width <= (int) $config['tire_width_max']; $width += (int) $config['tire_width_step']) {
            foreach ($ranges as $band) {
                if ($width <= (float) $band['max_width']) {
                    if ($widthJ >= (float) $band['min'] && $widthJ <= (float) $band['max']) {
                        $allowed[] = $width;
                    }
                    break;
                }
            }
        }

        if ($allowed === []) {
            throw new InvalidArgumentException('Для диска шириной ' . $widthJ . ' дюйма нет допустимых ширин шин.');
        }

        return [min($allowed), max($allowed)];
    }
}
