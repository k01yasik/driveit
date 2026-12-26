<?php

declare(strict_types=1);

namespace Tests\Feature\Calculators;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UtilizationCalculatorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_renders_form_disclaimer_and_seo_markup(): void
    {
        $this->get(route('calculators.utilization'))
            ->assertOk()
            ->assertSee('<title>Калькулятор утильсбора', false)
            ->assertSee('<h1>Калькулятор утильсбора', false)
            ->assertSee('name="importer"', false)
            ->assertSee('name="engine"', false)
            ->assertSee('name="age"', false)
            ->assertSee('name="volume"', false)
            ->assertSee('name="power"', false)
            ->assertSee('name="power_unit"', false)
            ->assertSee('Расчёт носит справочный характер')
            ->assertSee('не является офертой')
            ->assertSee('application/ld+json', false)
            ->assertSee('WebApplication')
            ->assertSee('FAQPage');
    }

    public function test_personal_ice_utilization_is_calculated_and_shown(): void
    {
        $this->post(route('calculators.utilization'), [
            'importer' => 'personal',
            'engine' => 'ice',
            'age' => 'lt3',
            'volume' => 1998,
            'power' => 253,
            'power_unit' => 'hp',
        ])
            ->assertOk()
            ->assertSee('57,12')
            ->assertSee('1 142 400')
            ->assertSee('20 000');
    }

    public function test_personal_electric_car_utilization_is_calculated_and_shown(): void
    {
        $this->post(route('calculators.utilization'), [
            'importer' => 'personal',
            'engine' => 'ev',
            'age' => 'gt7',
            'power' => 70,
            'power_unit' => 'kw',
        ])
            ->assertOk()
            ->assertSee('82,08')
            ->assertSee('1 641 600');
    }

    public function test_preferential_rate_is_explained_when_applied(): void
    {
        $this->post(route('calculators.utilization'), [
            'importer' => 'personal',
            'engine' => 'ice',
            'age' => 'lt3',
            'volume' => 1998,
            'power' => 150,
            'power_unit' => 'hp',
        ])
            ->assertOk()
            ->assertSee('3 400')
            ->assertSee('льготный', false);
    }

    public function test_invalid_payload_is_rejected(): void
    {
        $this->postJson(route('calculators.utilization'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['importer', 'engine', 'age', 'power', 'power_unit']);

        $this->postJson(route('calculators.utilization'), [
            'importer' => 'personal',
            'engine' => 'ice',
            'age' => 'lt3',
            'power' => 150,
            'power_unit' => 'hp',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['volume']);
    }
}
