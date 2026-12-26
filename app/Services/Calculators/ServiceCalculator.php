<?php

declare(strict_types=1);

namespace App\Services\Calculators;

use App\DTO\Calculators\ServiceInput;
use App\DTO\Calculators\ServiceResult;

/**
 * Стоимость технического обслуживания: плановые ТО по интервалу и внеплановый ремонт.
 *
 * ТО в год = годовой пробег / интервал; плановые ТО за год = ТО в год × стоимость одного ТО;
 * стоимость обслуживания за год = плановые + внеплановый ремонт; ₽/км = за год / годовой пробег.
 */
final class ServiceCalculator
{
    public function calculate(ServiceInput $input): ServiceResult
    {
        $servicesPerYear = $input->annualKm / $input->intervalKm;
        $plannedPerYear = $servicesPerYear * $input->serviceCost;
        $totalPerYear = $plannedPerYear + $input->extraPerYear;

        return new ServiceResult(
            intervalKm: $input->intervalKm,
            serviceCost: $input->serviceCost,
            annualKm: $input->annualKm,
            years: $input->years,
            extraPerYear: $input->extraPerYear,
            servicesPerYear: round($servicesPerYear, 2),
            plannedPerYear: round($plannedPerYear, 2),
            totalPerYear: round($totalPerYear, 2),
            servicesForTerm: round($servicesPerYear * $input->years, 2),
            plannedForTerm: round($plannedPerYear * $input->years, 2),
            totalForTerm: round($totalPerYear * $input->years, 2),
            costPerKm: round($totalPerYear / $input->annualKm, 2),
        );
    }
}
