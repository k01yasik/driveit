<?php

declare(strict_types=1);

namespace Tests\Feature\Calculators;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomsCalculatorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_renders_form_disclaimer_and_seo_markup(): void
    {
        $this->get(route('calculators.customs'))
            ->assertOk()
            ->assertSee('<title>Калькулятор растаможки', false)
            ->assertSee('<h1>Калькулятор растаможки', false)
            ->assertSee('name="importer"', false)
            ->assertSee('name="engine"', false)
            ->assertSee('name="age"', false)
            ->assertSee('name="volume"', false)
            ->assertSee('name="power"', false)
            ->assertSee('name="power_unit"', false)
            ->assertSee('name="price"', false)
            ->assertSee('name="currency"', false)
            ->assertSee('name="rate"', false)
            ->assertSee('name="eur_rate"', false)
            ->assertSee('Расчёт носит справочный характер')
            ->assertSee('не является офертой')
            ->assertSee('application/ld+json', false)
            ->assertSee('WebApplication')
            ->assertSee('FAQPage');
    }

    public function test_personal_petrol_import_is_calculated_and_shown(): void
    {
        $this->post(route('calculators.customs'), [
            'importer' => 'personal',
            'engine' => 'petrol',
            'age' => '3to5',
            'volume' => 2000,
            'power' => 150,
            'power_unit' => 'hp',
            'price' => 20000,
            'currency' => 'EUR',
            'rate' => 90,
        ])
            ->assertOk()
            ->assertSee('486 000')
            ->assertSee('13 541')
            ->assertSee('5 200')
            ->assertSee('504 741')
            ->assertSee('2 304 741')
            ->assertSee('2,7 € за 1 см³ рабочего объёма');
    }

    public function test_personal_electric_car_import_is_calculated_and_shown(): void
    {
        $this->post(route('calculators.customs'), [
            'importer' => 'personal',
            'engine' => 'ev',
            'age' => 'lt3',
            'power' => 70,
            'power_unit' => 'kw',
            'price' => 2500000,
            'currency' => 'RUB',
            'eur_rate' => 90,
        ])
            ->assertOk()
            ->assertSee('375 000')
            ->assertSee('633 814')
            ->assertSee('991 200')
            ->assertSee('2 019 528');
    }

    public function test_invalid_payload_is_rejected(): void
    {
        $this->postJson(route('calculators.customs'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'importer', 'engine', 'age', 'power', 'power_unit', 'price', 'currency', 'rate', 'eur_rate',
            ]);
    }

    public function test_volume_is_required_for_ice_but_not_for_electric_cars(): void
    {
        $base = [
            'importer' => 'personal',
            'age' => 'lt3',
            'power' => 100,
            'power_unit' => 'hp',
            'price' => 1000000,
            'currency' => 'RUB',
            'eur_rate' => 90,
        ];

        $this->postJson(route('calculators.customs'), $base + ['engine' => 'petrol'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['volume']);

        $this->postJson(route('calculators.customs'), $base + ['engine' => 'ev'])
            ->assertOk();
    }

    public function test_rub_payload_requires_euro_rate_and_other_currency_requires_rate(): void
    {
        $this->postJson(route('calculators.customs'), [
            'importer' => 'personal',
            'engine' => 'petrol',
            'age' => 'lt3',
            'volume' => 1500,
            'power' => 120,
            'power_unit' => 'hp',
            'price' => 1000000,
            'currency' => 'RUB',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['eur_rate'])
            ->assertJsonMissingValidationErrors(['rate']);

        $this->postJson(route('calculators.customs'), [
            'importer' => 'personal',
            'engine' => 'petrol',
            'age' => 'lt3',
            'volume' => 1500,
            'power' => 120,
            'power_unit' => 'hp',
            'price' => 10000,
            'currency' => 'USD',
            'eur_rate' => 90,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['rate']);
    }
}
