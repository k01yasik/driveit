<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Calculators;

use App\DTO\Calculators\UtilizationInput;
use App\Services\Calculators\UtilizationFeeCalculator;
use Tests\TestCase;

/**
 * Утильсбор для легковых M1: коэффициенты ПП РФ № 1291 в ред. ПП № 1713 (с 01.12.2025)
 * и ежегодная индексация коэффициентов (2026–2030).
 */
class UtilizationFeeCalculatorTest extends TestCase
{
    private function calculator(): UtilizationFeeCalculator
    {
        return new UtilizationFeeCalculator();
    }

    public function test_personal_import_of_new_253_hp_sedan_uses_power_band_coefficient(): void
    {
        $result = $this->calculator()->calculate(new UtilizationInput(
            engine: UtilizationInput::ENGINE_ICE,
            volumeCc: 1998,
            powerKw: 186.08,
            isNew: true,
            personal: true,
        ), 2026);

        $this->assertSame(57.12, $result->coefficient);
        $this->assertSame(20000, $result->baseRate);
        $this->assertSame(1142400, $result->amount);
        $this->assertSame(2026, $result->year);
        $this->assertFalse($result->preferential);
        $this->assertSame(183.88, $result->powerMinKw);
        $this->assertSame(205.94, $result->powerMaxKw);
    }

    public function test_preferential_rate_applies_up_to_160_hp_for_personal_ice(): void
    {
        $new = $this->calculator()->calculate(new UtilizationInput(
            engine: UtilizationInput::ENGINE_ICE,
            volumeCc: 1998,
            powerKw: 117.68,
            isNew: true,
            personal: true,
        ), 2026);
        $used = $this->calculator()->calculate(new UtilizationInput(
            engine: UtilizationInput::ENGINE_ICE,
            volumeCc: 1998,
            powerKw: 117.68,
            isNew: false,
            personal: true,
        ), 2026);

        $this->assertSame(0.17, $new->coefficient);
        $this->assertSame(3400, $new->amount);
        $this->assertTrue($new->preferential);
        $this->assertSame(95.61, $new->powerMinKw);
        $this->assertSame(117.68, $new->powerMaxKw);

        $this->assertSame(0.26, $used->coefficient);
        $this->assertSame(5200, $used->amount);
        $this->assertTrue($used->preferential);
    }

    public function test_power_above_160_hp_loses_preferential_rate(): void
    {
        $result = $this->calculator()->calculate(new UtilizationInput(
            engine: UtilizationInput::ENGINE_ICE,
            volumeCc: 1998,
            powerKw: 118.42,
            isNew: true,
            personal: true,
        ), 2026);

        $this->assertSame(45.0, $result->coefficient);
        $this->assertSame(900000, $result->amount);
        $this->assertFalse($result->preferential);
    }

    public function test_used_car_above_160_hp_uses_used_coefficient(): void
    {
        $result = $this->calculator()->calculate(new UtilizationInput(
            engine: UtilizationInput::ENGINE_ICE,
            volumeCc: 1998,
            powerKw: 186.08,
            isNew: false,
            personal: true,
        ), 2026);

        $this->assertSame(91.92, $result->coefficient);
        $this->assertSame(1838400, $result->amount);
    }

    public function test_volume_over_3000_loses_preferential_rate(): void
    {
        $result = $this->calculator()->calculate(new UtilizationInput(
            engine: UtilizationInput::ENGINE_ICE,
            volumeCc: 3456,
            powerKw: 110.33,
            isNew: true,
            personal: true,
        ), 2026);

        $this->assertSame(129.2, $result->coefficient);
        $this->assertSame(2584000, $result->amount);
        $this->assertFalse($result->preferential);
        $this->assertSame(3500, $result->volumeMax);
    }

    public function test_personal_ev_preferential_threshold_is_80_hp(): void
    {
        $cheap = $this->calculator()->calculate(new UtilizationInput(
            engine: UtilizationInput::ENGINE_EV,
            volumeCc: 0,
            powerKw: 55.0,
            isNew: true,
            personal: true,
        ), 2026);
        $powerful = $this->calculator()->calculate(new UtilizationInput(
            engine: UtilizationInput::ENGINE_EV,
            volumeCc: 0,
            powerKw: 70.0,
            isNew: true,
            personal: true,
        ), 2026);

        $this->assertSame(0.17, $cheap->coefficient);
        $this->assertSame(3400, $cheap->amount);
        $this->assertTrue($cheap->preferential);

        $this->assertSame(49.56, $powerful->coefficient);
        $this->assertSame(991200, $powerful->amount);
        $this->assertFalse($powerful->preferential);
    }

    public function test_commercial_ice_uses_commercial_scale(): void
    {
        $new = $this->calculator()->calculate(new UtilizationInput(
            engine: UtilizationInput::ENGINE_ICE,
            volumeCc: 1998,
            powerKw: 117.68,
            isNew: true,
            personal: false,
        ), 2026);
        $used = $this->calculator()->calculate(new UtilizationInput(
            engine: UtilizationInput::ENGINE_ICE,
            volumeCc: 1998,
            powerKw: 117.68,
            isNew: false,
            personal: false,
        ), 2026);

        $this->assertSame(40.04, $new->coefficient);
        $this->assertSame(800800, $new->amount);
        $this->assertSame(70.44, $used->coefficient);
        $this->assertSame(1408800, $used->amount);
    }

    public function test_commercial_ev_uses_commercial_scale(): void
    {
        $result = $this->calculator()->calculate(new UtilizationInput(
            engine: UtilizationInput::ENGINE_EV,
            volumeCc: 0,
            powerKw: 55.0,
            isNew: true,
            personal: false,
        ), 2026);

        $this->assertSame(40.04, $result->coefficient);
        $this->assertSame(800800, $result->amount);
    }

    public function test_coefficients_are_indexed_by_year(): void
    {
        $y2027 = $this->calculator()->calculate(new UtilizationInput(
            engine: UtilizationInput::ENGINE_ICE,
            volumeCc: 1998,
            powerKw: 186.08,
            isNew: true,
            personal: true,
        ), 2027);
        $y2030 = $this->calculator()->calculate(new UtilizationInput(
            engine: UtilizationInput::ENGINE_ICE,
            volumeCc: 1998,
            powerKw: 186.08,
            isNew: true,
            personal: true,
        ), 2030);

        $this->assertSame(62.83, $y2027->coefficient);
        $this->assertSame(1256600, $y2027->amount);
        $this->assertSame(83.63, $y2030->coefficient);
        $this->assertSame(1672600, $y2030->amount);
    }
}
