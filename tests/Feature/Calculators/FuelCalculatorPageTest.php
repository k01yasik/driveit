<?php

declare(strict_types=1);

namespace Tests\Feature\Calculators;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FuelCalculatorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_renders_two_forms_disclaimer_and_seo_markup(): void
    {
        $this->get(route('calculators.fuel'))
            ->assertOk()
            ->assertSee('<title>Калькулятор расхода топлива', false)
            ->assertSee('<h1>Калькулятор расхода топлива', false)
            ->assertSee('name="trip_consumption"', false)
            ->assertSee('name="trip_price"', false)
            ->assertSee('name="trip_distance"', false)
            ->assertSee('name="actual_distance"', false)
            ->assertSee('name="actual_liters"', false)
            ->assertSee('name="actual_price"', false)
            ->assertSee('Расчёт носит справочный характер')
            ->assertSee('не является офертой')
            ->assertSee('application/ld+json', false)
            ->assertSee('WebApplication')
            ->assertSee('FAQPage');
    }

    public function test_trip_cost_is_calculated_and_shown(): void
    {
        $this->post(route('calculators.fuel'), [
            'mode' => 'trip',
            'trip_consumption' => 8.5,
            'trip_price' => 62,
            'trip_distance' => 500,
        ])
            ->assertOk()
            ->assertSee('42,5')
            ->assertSee('2 635')
            ->assertSee('5,27')
            ->assertSee('Стоимость поездки');
    }

    public function test_actual_consumption_is_calculated_and_shown(): void
    {
        $this->post(route('calculators.fuel'), [
            'mode' => 'actual',
            'actual_distance' => 450,
            'actual_liters' => 38,
            'actual_price' => 62,
        ])
            ->assertOk()
            ->assertSee('8,44')
            ->assertSee('2 356')
            ->assertSee('5,24')
            ->assertSee('523,56')
            ->assertSee('Фактический расход');
    }

    public function test_invalid_trip_payload_is_rejected(): void
    {
        $this->postJson(route('calculators.fuel'), ['mode' => 'trip'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['trip_consumption', 'trip_price', 'trip_distance']);

        $this->postJson(route('calculators.fuel'), [
            'mode' => 'trip',
            'trip_consumption' => 0,
            'trip_price' => 0,
            'trip_distance' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['trip_consumption', 'trip_price', 'trip_distance']);
    }

    public function test_invalid_actual_payload_is_rejected(): void
    {
        $this->postJson(route('calculators.fuel'), ['mode' => 'actual'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['actual_distance', 'actual_liters', 'actual_price']);

        $this->postJson(route('calculators.fuel'), [
            'mode' => 'actual',
            'actual_distance' => 0,
            'actual_liters' => 0,
            'actual_price' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['actual_distance', 'actual_liters', 'actual_price']);
    }

    public function test_unknown_mode_is_rejected(): void
    {
        $this->postJson(route('calculators.fuel'), ['mode' => 'other'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['mode']);
    }
}
