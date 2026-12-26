<?php

declare(strict_types=1);

namespace Tests\Feature\Calculators;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransportTaxCalculatorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_renders_form_disclaimer_and_seo_markup(): void
    {
        $this->get(route('calculators.transport-tax'))
            ->assertOk()
            ->assertSee('<title>Калькулятор транспортного налога', false)
            ->assertSee('<h1>Калькулятор транспортного налога', false)
            ->assertSee('name="region"', false)
            ->assertSee('name="power"', false)
            ->assertSee('name="months"', false)
            ->assertSee('name="multiplier"', false)
            ->assertSee('Москва')
            ->assertSee('Расчёт носит справочный характер')
            ->assertSee('не является офертой')
            ->assertSee('application/ld+json', false)
            ->assertSee('WebApplication')
            ->assertSee('FAQPage');
    }

    public function test_moscow_120_hp_car_is_calculated_and_shown(): void
    {
        $this->post(route('calculators.transport-tax'), [
            'region' => '77',
            'power' => 120,
            'months' => 12,
            'multiplier' => 1,
        ])
            ->assertOk()
            ->assertSee('Москва')
            ->assertSee('31 ₽ за 1 л. с.')
            ->assertSee('3 720');
    }

    public function test_partial_year_and_luxury_multiplier_are_applied(): void
    {
        $this->post(route('calculators.transport-tax'), [
            'region' => '77',
            'power' => 120,
            'months' => 6,
            'multiplier' => 3,
        ])
            ->assertOk()
            ->assertSee('5 580')
            ->assertSee('× 3');
    }

    public function test_region_rate_and_zero_tax_regions_are_supported(): void
    {
        $this->post(route('calculators.transport-tax'), [
            'region' => '16',
            'power' => 80,
            'months' => 12,
            'multiplier' => 1,
        ])
            ->assertOk()
            ->assertSee('Республика Татарстан')
            ->assertSee('10 ₽ за 1 л. с.')
            ->assertSee('800');
    }

    public function test_invalid_payload_is_rejected(): void
    {
        $this->postJson(route('calculators.transport-tax'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['region', 'power', 'months', 'multiplier']);

        $this->postJson(route('calculators.transport-tax'), [
            'region' => '00',
            'power' => 0,
            'months' => 13,
            'multiplier' => 2,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['region', 'power', 'months', 'multiplier']);
    }
}
