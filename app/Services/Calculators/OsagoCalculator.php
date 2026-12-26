<?php

declare(strict_types=1);

namespace App\Services\Calculators;

use App\DTO\Calculators\OsagoInput;
use App\DTO\Calculators\OsagoResult;
use InvalidArgumentException;

/**
 * ОСАГО для легковых автомобилей категории «B»/«BE» (собственник — физлицо).
 *
 * Т = ТБ × КТ × КБМ × КВС × КО × КМ × КС (Указание Банка России от 09.10.2025 № 7204-У).
 * Так как страховщик выбирает базовую ставку внутри коридора ТБ, результат — диапазон.
 */
final class OsagoCalculator
{
    public function calculate(OsagoInput $input): OsagoResult
    {
        $config = config('calculators.osago');

        [$regionName, $territoryName, $kt] = $this->territory($config['territories'], $input->territory);

        if (! isset($config['kbm'][$input->kbmClass])) {
            throw new InvalidArgumentException('Неизвестный класс КБМ: ' . $input->kbmClass);
        }

        if ($input->restricted) {
            $kbmClass = $input->kbmClass;
            $kbm = (float) $config['kbm'][$kbmClass];
            $kvs = $config['kvs']['matrix'][$input->ageBand][$input->expBand] ?? null;

            if ($kvs === null) {
                throw new InvalidArgumentException('Такое сочетание возраста и стажа водителя невозможно.');
            }

            $kvs = (float) $kvs;
            $kvsApplied = true;
            $ko = (float) $config['ko']['restricted'];
        } else {
            // Без ограничения числа водителей: КБМ соответствует 3-му классу, КВС не применяется.
            $kbmClass = (string) $config['kbm_default_class'];
            $kbm = (float) $config['kbm'][$kbmClass];
            $kvs = 1.0;
            $kvsApplied = false;
            $ko = (float) $config['ko']['unrestricted'];
        }

        $km = $this->km($input->powerHp, $config['km']);
        $ks = $this->ks($input->seasonMonths, $config['ks']);

        $factor = $kt * $kbm * $kvs * $ko * $km * $ks;
        $baseMin = (int) $config['base']['min'];
        $baseMax = (int) $config['base']['max'];

        return new OsagoResult(
            regionName: $regionName,
            territoryName: $territoryName,
            kt: $kt,
            kbmClass: $kbmClass,
            kbm: $kbm,
            kvs: $kvs,
            kvsApplied: $kvsApplied,
            ko: $ko,
            km: $km,
            ks: $ks,
            baseMin: $baseMin,
            baseMax: $baseMax,
            min: (int) round($baseMin * $factor),
            max: (int) round($baseMax * $factor),
            restricted: $input->restricted,
        );
    }

    /**
     * @param list<array{region: string, territories: list<array{name: string, kt: float}>}> $territories
     * @return array{0: string, 1: string, 2: float}
     */
    private function territory(array $territories, string $value): array
    {
        if (! preg_match('/^(\d+):(\d+)$/', $value, $matches)) {
            throw new InvalidArgumentException('Неизвестная территория: ' . $value);
        }

        $region = $territories[(int) $matches[1]] ?? null;
        $territory = $region['territories'][(int) $matches[2]] ?? null;

        if ($region === null || $territory === null) {
            throw new InvalidArgumentException('Неизвестная территория: ' . $value);
        }

        return [$region['region'], $territory['name'], (float) $territory['kt']];
    }

    /**
     * @param list<array{max: int|null, coef: float}> $bands
     */
    private function km(float $powerHp, array $bands): float
    {
        foreach ($bands as $band) {
            if ($band['max'] === null || $powerHp <= (float) $band['max'] + 1e-9) {
                return (float) $band['coef'];
            }
        }

        throw new InvalidArgumentException('Не найдена ставка КМ.');
    }

    /**
     * @param list<array{max_months: int|null, coef: float}> $bands
     */
    private function ks(?int $months, array $bands): float
    {
        if ($months === null || $months > 9) {
            $months = 12;
        }

        foreach ($bands as $band) {
            if ($band['max_months'] === null || $months <= (int) $band['max_months']) {
                return (float) $band['coef'];
            }
        }

        throw new InvalidArgumentException('Не найдена ставка КС.');
    }
}
