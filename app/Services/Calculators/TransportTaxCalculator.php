<?php

declare(strict_types=1);

namespace App\Services\Calculators;

use App\DTO\Calculators\TransportTaxInput;
use App\DTO\Calculators\TransportTaxResult;
use InvalidArgumentException;

/**
 * Транспортный налог на легковой автомобиль: ставка региона × мощность × (месяцы владения / 12)
 * × повышающий коэффициент (3 — для автомобилей из перечня Минпромторга).
 */
final class TransportTaxCalculator
{
    public function calculate(TransportTaxInput $input, ?int $year = null): TransportTaxResult
    {
        $config = config('calculators.transport-tax');
        $region = $this->region($config['regions'], $input->regionCode);

        $rate = null;
        $bandFrom = 0.0;
        $bandTo = null;

        foreach ($region['bands'] as [$from, $to, $value]) {
            if ($input->powerHp > $from && ($to === null || $input->powerHp <= $to)) {
                $rate = (float) $value;
                $bandFrom = (float) $from;
                $bandTo = $to === null ? null : (float) $to;
                break;
            }
        }

        if ($rate === null) {
            throw new InvalidArgumentException('Не найдена ставка для мощности ' . $input->powerHp . ' л. с.');
        }

        $monthsFactor = round($input->months / 12, 4);
        $amount = (int) round($rate * $input->powerHp * $monthsFactor * $input->multiplier);

        return new TransportTaxResult(
            regionCode: $region['code'],
            regionName: $region['name'],
            rate: $rate,
            bandFrom: $bandFrom,
            bandTo: $bandTo,
            powerHp: $input->powerHp,
            months: $input->months,
            monthsFactor: $monthsFactor,
            multiplier: $input->multiplier,
            amount: $amount,
        );
    }

    /**
     * @param list<array{code: string, name: string, bands: list<array{0: int|float, 1: int|float|null, 2: int|float}>}> $regions
     * @return array{code: string, name: string, bands: list<array{0: int|float, 1: int|float|null, 2: int|float}>}
     */
    private function region(array $regions, string $code): array
    {
        $normalized = str_pad(preg_replace('/\D+/', '', $code) ?? '', 2, '0', STR_PAD_LEFT);

        foreach ($regions as $region) {
            if ($region['code'] === $normalized) {
                return $region;
            }
        }

        throw new InvalidArgumentException('Неизвестный регион: ' . $code);
    }
}
