<?php

declare(strict_types=1);

namespace Tests\Feature\Calculators;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceCalculatorPageTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'interval' => 15000,
            'service_cost' => 12000,
            'annual_km' => 20000,
            'years' => 5,
            'extra' => 10000,
        ], $overrides);
    }

    public function test_page_renders_form_disclaimer_and_seo_markup(): void
    {
        $this->get(route('calculators.service'))
            ->assertOk()
            ->assertSee('<title>Калькулятор стоимости ТО', false)
            ->assertSee('<h1>Калькулятор стоимости ТО', false)
            ->assertSee('name="interval"', false)
            ->assertSee('name="service_cost"', false)
            ->assertSee('name="annual_km"', false)
            ->assertSee('name="years"', false)
            ->assertSee('name="extra"', false)
            ->assertSee('Расчёт носит справочный характер')
            ->assertSee('не является офертой')
            ->assertSee('application/ld+json', false)
            ->assertSee('WebApplication')
            ->assertSee('FAQPage');
    }

    public function test_service_costs_are_calculated_and_shown(): void
    {
        $this->post(route('calculators.service'), $this->payload())
            ->assertOk()
            ->assertSee('1,33')
            ->assertSee('16 000')
            ->assertSee('26 000')
            ->assertSee('6,67')
            ->assertSee('130 000')
            ->assertSee('1,3');
    }

    public function test_second_example_is_calculated_and_shown(): void
    {
        $this->post(route('calculators.service'), $this->payload([
            'interval' => 10000,
            'service_cost' => 8000,
            'annual_km' => 15000,
            'years' => 3,
            'extra' => 5000,
        ]))
            ->assertOk()
            ->assertSee('1,5')
            ->assertSee('12 000')
            ->assertSee('17 000')
            ->assertSee('51 000')
            ->assertSee('1,13');
    }

    public function test_invalid_payload_is_rejected(): void
    {
        $this->postJson(route('calculators.service'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['interval', 'service_cost', 'annual_km', 'years', 'extra']);

        $this->postJson(route('calculators.service'), $this->payload([
            'interval' => 0,
            'service_cost' => 0,
            'annual_km' => 0,
            'years' => 0,
            'extra' => -1,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['interval', 'service_cost', 'annual_km', 'years', 'extra']);
    }
}
