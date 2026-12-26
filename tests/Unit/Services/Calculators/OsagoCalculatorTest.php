<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Calculators;

use App\DTO\Calculators\OsagoInput;
use App\Services\Calculators\OsagoCalculator;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * ОСАГО, категории «B»/«BE», собственник — физлицо: Указание Банка России от 09.10.2025 № 7204-У
 * (ред. от 04.05.2026). Т = ТБ × КТ × КБМ × КВС × КО × КМ × КС; результат — диапазон
 * от минимальной до максимальной базовой ставки.
 */
class OsagoCalculatorTest extends TestCase
{
    private function calculator(): OsagoCalculator
    {
        return new OsagoCalculator();
    }

    private function territory(string $regionName, string $territoryName = 'Москва'): string
    {
        $regions = config('calculators.osago.territories');
        foreach ($regions as $ri => $region) {
            if ($region['region'] !== $regionName) {
                continue;
            }
            foreach ($region['territories'] as $ti => $territory) {
                if ($territory['name'] === $territoryName) {
                    return $ri . ':' . $ti;
                }
            }
        }

        $this->fail('Территория не найдена: ' . $regionName . ' / ' . $territoryName);
    }

    public function test_moscow_driver_with_experience_gets_a_range_between_base_tariffs(): void
    {
        // Москва (КТ 1,8), 35–39 лет, стаж 10–15 лет (КВС 0,94), 4-й класс КБМ (1,0),
        // с ограничением водителей (КО 1), 150 л. с. (КМ 1,4), круглый год (КС 1).
        $result = $this->calculator()->calculate(new OsagoInput(
            territory: $this->territory('Москва'),
            kbmClass: '4',
            ageBand: 4,
            expBand: 6,
            restricted: true,
            powerHp: 150.0,
            seasonMonths: null,
        ));

        $this->assertSame(1.8, $result->kt);
        $this->assertSame(1.0, $result->kbm);
        $this->assertSame(0.94, $result->kvs);
        $this->assertSame(1.0, $result->ko);
        $this->assertSame(1.4, $result->km);
        $this->assertSame(1.0, $result->ks);
        $this->assertSame(1399, $result->baseMin);
        $this->assertSame(8665, $result->baseMax);
        $this->assertSame(3314, $result->min);
        $this->assertSame(20526, $result->max);
    }

    public function test_unrestricted_policy_uses_ko_316_and_skips_kvs_and_kbm_history(): void
    {
        $result = $this->calculator()->calculate(new OsagoInput(
            territory: $this->territory('Москва'),
            kbmClass: '13',
            ageBand: 0,
            expBand: 0,
            restricted: false,
            powerHp: 150.0,
            seasonMonths: null,
        ));

        $this->assertSame(3.16, $result->ko);
        // Без ограничений КБМ соответствует 3-му классу (1,17), КВС не применяется.
        $this->assertSame('3', $result->kbmClass);
        $this->assertSame(1.17, $result->kbm);
        $this->assertSame(1.0, $result->kvs);
        $this->assertFalse($result->kvsApplied);
        $this->assertSame(13034, $result->min);
        $this->assertSame(80731, $result->max);
    }

    public function test_novosibirsk_high_risk_territory_and_seasonal_use(): void
    {
        // Новосибирск — КТ 2,34 (повышенный), 25–29 лет, стаж 3–5 лет (КВС 1,09),
        // класс M (3,92), 200 л. с. (КМ 1,6), 6 месяцев (КС 0,7).
        $result = $this->calculator()->calculate(new OsagoInput(
            territory: $this->territory('Новосибирская область', 'Новосибирск'),
            kbmClass: 'M',
            ageBand: 2,
            expBand: 3,
            restricted: true,
            powerHp: 200.0,
            seasonMonths: 6,
        ));

        $this->assertSame(2.34, $result->kt);
        $this->assertSame(3.92, $result->kbm);
        $this->assertSame(1.09, $result->kvs);
        $this->assertSame(1.6, $result->km);
        $this->assertSame(0.7, $result->ks);
        $this->assertSame(15666, $result->min);
        $this->assertSame(97032, $result->max);
    }

    public function test_power_and_season_boundaries(): void
    {
        $fifty = $this->calculator()->calculate(new OsagoInput(
            territory: $this->territory('Москва'),
            kbmClass: '4',
            ageBand: 4,
            expBand: 6,
            restricted: true,
            powerHp: 50.0,
            seasonMonths: 3,
        ));

        $this->assertSame(0.6, $fifty->km);
        $this->assertSame(0.5, $fifty->ks);
        // 1399 × 1,8 × 0,94 × 0,6 × 0,5 = 710,0…; 8665 × … = 4 398,0…
        $this->assertSame(710, $fifty->min);
        $this->assertSame(4398, $fifty->max);

        $over150 = $this->calculator()->calculate(new OsagoInput(
            territory: $this->territory('Москва'),
            kbmClass: '4',
            ageBand: 4,
            expBand: 6,
            restricted: true,
            powerHp: 151.0,
            seasonMonths: 10,
        ));

        $this->assertSame(1.6, $over150->km);
        $this->assertSame(1.0, $over150->ks);
    }

    public function test_impossible_age_and_experience_combination_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator()->calculate(new OsagoInput(
            territory: $this->territory('Москва'),
            kbmClass: '3',
            ageBand: 0,   // 18–21 год
            expBand: 6,   // стаж 10–15 лет — невозможно
            restricted: true,
            powerHp: 120.0,
            seasonMonths: null,
        ));
    }

    public function test_unknown_territory_and_kbm_class_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator()->calculate(new OsagoInput(
            territory: '999:999',
            kbmClass: '3',
            ageBand: 4,
            expBand: 6,
            restricted: true,
            powerHp: 120.0,
            seasonMonths: null,
        ));
    }
}
