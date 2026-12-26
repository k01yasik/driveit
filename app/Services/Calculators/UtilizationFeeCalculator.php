<?php

declare(strict_types=1);

namespace App\Services\Calculators;

use App\DTO\Calculators\UtilizationInput;
use App\DTO\Calculators\UtilizationResult;
use InvalidArgumentException;

/**
 * Утилизационный сбор на легковые автомобили категории M1.
 *
 * Сбор = базовая ставка (20 000 ₽) × коэффициент из перечня к ПП РФ № 1291
 * (в редакции ПП РФ № 1713). Коэффициент зависит от типа двигателя, объёма,
 * мощности, возраста и того, ввозится ли автомобиль для личного пользования.
 */
final class UtilizationFeeCalculator
{
    /** Льготные коэффициенты для личного пользования: новый / старше 3 лет. */
    private const PREFERENTIAL = [0.17, 0.26];

    public function calculate(UtilizationInput $input, ?int $year = null): UtilizationResult
    {
        $config = config('calculators.utilization');
        $year = $this->resolveYear($year, $config);
        $baseRate = (int) $config['base_rate'];

        if ($input->engine === UtilizationInput::ENGINE_EV) {
            [$coefficient, $powerMinKw, $powerMaxKw] = $this->evCoefficient(
                $input->personal ? $config['ev']['personal'] : $config['ev']['commercial'],
                $input,
                $year
            );
            $volumeMax = null;
        } else {
            [$coefficient, $volumeMax, $powerMinKw, $powerMaxKw] = $this->iceCoefficient(
                $input->personal ? $config['ice']['personal'] : $config['ice']['commercial'],
                $input,
                $year
            );
        }

        return new UtilizationResult(
            year: $year,
            baseRate: $baseRate,
            coefficient: $coefficient,
            amount: (int) round($baseRate * $coefficient),
            preferential: in_array($coefficient, self::PREFERENTIAL, true),
            volumeMax: $volumeMax,
            powerMinKw: $powerMinKw,
            powerMaxKw: $powerMaxKw,
        );
    }

    /**
     * @param array<string, mixed> $config
     */
    private function resolveYear(?int $year, array $config): int
    {
        $years = array_map('intval', (array) $config['years']);
        $year ??= (int) config('calculators.year');

        return max(min($years), min(max($years), $year));
    }

    /**
     * @param list<array{kw_max: float|null, coef: array<int, array{0: float, 1: float}>}> $bands
     * @return array{0: float, 1: float, 2: float|null}
     */
    private function evCoefficient(array $bands, UtilizationInput $input, int $year): array
    {
        $powerKw = round($input->powerKw, 2);
        $selected = $this->lastBand($bands);
        $minKw = 0.0;

        foreach ($bands as $band) {
            if ($band['kw_max'] === null || $powerKw <= (float) $band['kw_max'] + 1e-9) {
                $selected = $band;
                break;
            }
            $minKw = (float) $band['kw_max'];
        }

        return [$this->coefficientFor($selected, $input->isNew, $year), $minKw, $selected['kw_max']];
    }

    /**
     * @param list<array{vol_max: int|null, bands: list<array{kw_max: float|null, coef: array<int, array{0: float, 1: float}>}>}> $volumes
     * @return array{0: float, 1: int|null, 2: float, 3: float|null}
     */
    private function iceCoefficient(array $volumes, UtilizationInput $input, int $year): array
    {
        $volumeBand = $this->lastBand($volumes);

        foreach ($volumes as $group) {
            if ($group['vol_max'] === null || $input->volumeCc <= (int) $group['vol_max']) {
                $volumeBand = $group;
                break;
            }
        }

        $powerKw = round($input->powerKw, 2);
        $powerBand = $this->lastBand($volumeBand['bands']);
        $minKw = 0.0;

        foreach ($volumeBand['bands'] as $band) {
            if ($band['kw_max'] === null || $powerKw <= (float) $band['kw_max'] + 1e-9) {
                $powerBand = $band;
                break;
            }
            $minKw = (float) $band['kw_max'];
        }

        return [
            $this->coefficientFor($powerBand, $input->isNew, $year),
            $volumeBand['vol_max'],
            $minKw,
            $powerBand['kw_max'],
        ];
    }

    /**
     * @param array{kw_max?: float|null, coef: array<int, array{0: float, 1: float}>} $band
     */
    private function coefficientFor(array $band, bool $isNew, int $year): float
    {
        $years = array_keys($band['coef']);
        $effectiveYear = min(max($year, (int) min($years)), (int) max($years));
        $pair = $band['coef'][$effectiveYear];

        if (! isset($pair)) {
            throw new InvalidArgumentException('В справочнике нет коэффициентов на ' . $effectiveYear . ' год.');
        }

        return (float) ($isNew ? $pair[0] : $pair[1]);
    }

    /**
     * @template T
     * @param list<T> $items
     * @return T
     */
    private function lastBand(array $items): mixed
    {
        if ($items === []) {
            throw new InvalidArgumentException('Пустая таблица коэффициентов утильсбора.');
        }

        return $items[array_key_last($items)];
    }
}
