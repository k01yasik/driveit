<?php

declare(strict_types=1);

namespace App\Services\Calculators;

use App\DTO\Calculators\CustomsInput;
use App\DTO\Calculators\CustomsResult;
use App\DTO\Calculators\UtilizationInput;
use InvalidArgumentException;

/**
 * Таможенные платежи при ввозе легкового автомобиля: пошлина, акциз, НДС,
 * сбор за таможенные операции и утилизационный сбор.
 */
final class CustomsCalculator
{
    public function __construct(private readonly UtilizationFeeCalculator $utilization)
    {
    }

    public function calculate(CustomsInput $input, ?int $year = null): CustomsResult
    {
        $config = config('calculators.customs');
        $year ??= (int) config('calculators.year');

        [$dutyRub, $dutyNote] = $this->duty($input, $config);

        // Акциз и НДС платит коммерческий ввоз, а для электромобилей — и физлицо
        // (электро не подпадает под единые ставки для личного пользования).
        $exciseRate = 0;
        $exciseRub = 0;
        $vatRate = 0;
        $vatRub = 0;

        if (! $input->isPersonal() || $input->isEv()) {
            $exciseRate = $this->exciseRate($input->powerHp, $year, $config);
            $exciseRub = (int) round($exciseRate * $input->powerHp);

            $vatRate = (int) $config['vat_rate'];
            $vatRub = (int) round($vatRate / 100 * ($input->priceRub + $dutyRub + $exciseRub));
        }

        $feeRub = $this->fee($input->priceRub, $config['fees']);

        $utilization = $this->utilization->calculate(new UtilizationInput(
            engine: $input->isEv() ? UtilizationInput::ENGINE_EV : UtilizationInput::ENGINE_ICE,
            volumeCc: $input->isEv() ? 0 : $input->volumeCc,
            powerKw: $input->powerKw,
            isNew: $input->isNew(),
            personal: $input->isPersonal(),
        ), $year);

        $totalRub = $dutyRub + $exciseRub + $vatRub + $feeRub + $utilization->amount;
        $priceRub = (int) round($input->priceRub);

        return new CustomsResult(
            dutyRub: $dutyRub,
            dutyNote: $dutyNote,
            exciseRub: $exciseRub,
            exciseRate: $exciseRate,
            vatRub: $vatRub,
            vatRate: $vatRate,
            feeRub: $feeRub,
            utilization: $utilization,
            totalRub: $totalRub,
            priceRub: $priceRub,
            totalWithCarRub: $priceRub + $totalRub,
        );
    }

    /**
     * @param array<string, mixed> $config
     * @return array{0: int, 1: string}
     */
    private function duty(CustomsInput $input, array $config): array
    {
        if ($input->isEv()) {
            $percent = (float) $config['ev_duty_percent'];

            return [
                (int) round($input->priceRub * $percent / 100),
                $this->num($percent) . '% таможенной стоимости',
            ];
        }

        if ($input->isPersonal()) {
            return $this->personalDuty($input, $config['duty']['personal']);
        }

        return $this->commercialDuty($input, $config['duty']['commercial']);
    }

    /**
     * Единые ставки для личного пользования (Решение Совета ЕЭК № 107).
     *
     * @param array<string, mixed> $table
     * @return array{0: int, 1: string}
     */
    private function personalDuty(CustomsInput $input, array $table): array
    {
        if ($input->age === CustomsInput::AGE_LT3) {
            foreach ($table['lt3'] as $bracket) {
                if ($bracket['max_eur'] !== null && $input->priceEur > (float) $bracket['max_eur'] + 1e-9) {
                    continue;
                }

                $byPercent = $input->priceEur * (float) $bracket['percent'] / 100;
                $byMin = (float) $bracket['min_per_cc'] * $input->volumeCc;
                $eur = max($byPercent, $byMin);
                $basis = $byPercent >= $byMin ? 'процент от стоимости' : 'минимум за см³';

                return [
                    (int) round($eur * $input->eurRate),
                    sprintf(
                        '%s%% стоимости, но не менее %s €/см³ (начислено: %s)',
                        $this->num((float) $bracket['percent']),
                        $this->num((float) $bracket['min_per_cc']),
                        $basis
                    ),
                ];
            }
        }

        $key = $input->age === CustomsInput::AGE_3_TO_5 ? '3to5' : 'gt5';

        foreach ($table[$key] as $bracket) {
            if ($bracket['max_cc'] !== null && $input->volumeCc > (int) $bracket['max_cc']) {
                continue;
            }

            $eur = (float) $bracket['per_cc'] * $input->volumeCc;

            return [
                (int) round($eur * $input->eurRate),
                $this->num((float) $bracket['per_cc']) . ' € за 1 см³ рабочего объёма',
            ];
        }

        throw new InvalidArgumentException('Не найдена ставка пошлины для личного пользования.');
    }

    /**
     * Ставки ЕТТ ЕАЭС для коммерческого ввоза.
     *
     * @param array<string, mixed> $table
     * @return array{0: int, 1: string}
     */
    private function commercialDuty(CustomsInput $input, array $table): array
    {
        $fuel = $input->engine === CustomsInput::ENGINE_DIESEL ? 'diesel' : 'petrol';
        $ageKey = match ($input->age) {
            CustomsInput::AGE_LT3 => 'lt3',
            CustomsInput::AGE_GT7 => 'gt7',
            default => '3to7',
        };

        foreach ($table[$fuel][$ageKey] as $bracket) {
            if ($bracket['max_cc'] !== null && $input->volumeCc > (int) $bracket['max_cc']) {
                continue;
            }

            if (isset($bracket['per_cc'])) {
                $eur = (float) $bracket['per_cc'] * $input->volumeCc;

                return [
                    (int) round($eur * $input->eurRate),
                    $this->num((float) $bracket['per_cc']) . ' € за 1 см³ рабочего объёма',
                ];
            }

            $byPercent = $input->priceRub * (float) $bracket['percent'] / 100;

            if (isset($bracket['min_per_cc'])) {
                $byMin = (float) $bracket['min_per_cc'] * $input->volumeCc * $input->eurRate;
                $basis = $byPercent >= $byMin ? 'процент от стоимости' : 'минимум за см³';

                return [
                    (int) round(max($byPercent, $byMin)),
                    sprintf(
                        '%s%% стоимости, но не менее %s €/см³ (начислено: %s)',
                        $this->num((float) $bracket['percent']),
                        $this->num((float) $bracket['min_per_cc']),
                        $basis
                    ),
                ];
            }

            return [
                (int) round($byPercent),
                $this->num((float) $bracket['percent']) . '% таможенной стоимости',
            ];
        }

        throw new InvalidArgumentException('Не найдена ставка пошлины для коммерческого ввоза.');
    }

    /**
     * @param array<string, mixed> $config
     */
    private function exciseRate(float $powerHp, int $year, array $config): int
    {
        $years = array_map('intval', array_keys($config['excise']));
        $effectiveYear = min(max($year, min($years)), max($years));
        $bands = $config['excise'][$effectiveYear] ?? $config['excise'][max($years)];

        foreach ($bands as $band) {
            if ($band['max_hp'] === null || $powerHp <= (float) $band['max_hp'] + 1e-9) {
                return (int) $band['rate'];
            }
        }

        throw new InvalidArgumentException('Не найдена ставка акциза.');
    }

    /**
     * @param list<array{max: int|null, fee: int}> $fees
     */
    private function fee(float $priceRub, array $fees): int
    {
        foreach ($fees as $band) {
            if ($band['max'] === null || $priceRub <= (float) $band['max'] + 1e-9) {
                return (int) $band['fee'];
            }
        }

        throw new InvalidArgumentException('Не найдена ставка сбора за таможенные операции.');
    }

    private function num(float $value): string
    {
        $formatted = number_format($value, 2, ',', '');

        return rtrim(rtrim($formatted, '0'), ',');
    }
}
