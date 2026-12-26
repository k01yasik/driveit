<?php

declare(strict_types=1);

namespace App\Services\Calculators;

use App\DTO\Calculators\FuelActualInput;
use App\DTO\Calculators\FuelActualResult;
use App\DTO\Calculators\FuelTripInput;
use App\DTO\Calculators\FuelTripResult;

/**
 * Калькулятор расхода топлива.
 *
 * Стоимость поездки: литры = расход / 100 × расстояние; стоимость = литры × цена;
 * цена километра = стоимость / расстояние.
 * Фактический расход: л/100 км = литры / расстояние × 100.
 */
final class FuelCalculator
{
    public function trip(FuelTripInput $input): FuelTripResult
    {
        $liters = $input->consumption / 100 * $input->distance;
        $cost = $liters * $input->price;

        return new FuelTripResult(
            consumption: $input->consumption,
            price: $input->price,
            distance: $input->distance,
            liters: round($liters, 2),
            cost: round($cost, 2),
            costPerKm: round($cost / $input->distance, 2),
        );
    }

    public function actual(FuelActualInput $input): FuelActualResult
    {
        $consumption = $input->liters / $input->distance * 100;
        $cost = $input->liters * $input->price;

        return new FuelActualResult(
            distance: $input->distance,
            liters: $input->liters,
            price: $input->price,
            consumption: round($consumption, 2),
            cost: round($cost, 2),
            costPerKm: round($cost / $input->distance, 2),
            costPer100: round($consumption * $input->price, 2),
        );
    }
}
