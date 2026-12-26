<?php

declare(strict_types=1);

namespace Tests\Feature\Calculators;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GboCalculatorPageTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'petrol_consumption' => 9,
            'petrol_price' => 62,
            'gas_consumption' => 11,
            'gas_price' => 28,
            'install_cost' => 60000,
            'annual_km' => 15000,
            'service' => 3000,
            'years' => 5,
        ], $overrides);
    }

    public function test_page_renders_form_disclaimer_and_seo_markup(): void
    {
        $this->get(route('calculators.gbo'))
            ->assertOk()
            ->assertSee('<title>Калькулятор окупаемости ГБО', false)
            ->assertSee('<h1>Калькулятор окупаемости ГБО', false)
            ->assertSee('name="petrol_consumption"', false)
            ->assertSee('name="petrol_price"', false)
            ->assertSee('name="gas_consumption"', false)
            ->assertSee('name="gas_price"', false)
            ->assertSee('name="install_cost"', false)
            ->assertSee('name="annual_km"', false)
            ->assertSee('name="service"', false)
            ->assertSee('name="years"', false)
            ->assertSee('Расчёт носит справочный характер')
            ->assertSee('не является офертой')
            ->assertSee('application/ld+json', false)
            ->assertSee('WebApplication')
            ->assertSee('FAQPage');
    }

    public function test_payback_is_calculated_and_shown(): void
    {
        $this->post(route('calculators.gbo'), $this->payload())
            ->assertOk()
            ->assertSee('34 500')
            ->assertSee('24 000')
            ->assertSee('20,9')
            ->assertSee('112 500')
            ->assertSee('2,5')
            ->assertSee('ГБО окупится');
    }

    public function test_expensive_gas_never_pays_off(): void
    {
        $this->post(route('calculators.gbo'), $this->payload(['gas_price' => 60]))
            ->assertOk()
            ->assertSee('−102')
            ->assertSee('ГБО не окупится');
    }

    public function test_slow_payback_shows_warning(): void
    {
        $this->post(route('calculators.gbo'), $this->payload([
            'petrol_consumption' => 8,
            'petrol_price' => 60,
            'gas_consumption' => 9,
            'gas_price' => 25,
            'install_cost' => 200000,
            'annual_km' => 10000,
        ]))
            ->assertOk()
            ->assertSee('106,7')
            ->assertSee('окупаемость дольше')
            ->assertDontSee('ГБО не окупится');
    }

    public function test_invalid_payload_is_rejected(): void
    {
        $this->postJson(route('calculators.gbo'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'petrol_consumption', 'petrol_price', 'gas_consumption', 'gas_price',
                'install_cost', 'annual_km', 'service', 'years',
            ]);

        $this->postJson(route('calculators.gbo'), $this->payload([
            'petrol_consumption' => 0,
            'petrol_price' => 0,
            'gas_consumption' => 0,
            'gas_price' => 0,
            'install_cost' => 0,
            'annual_km' => 0,
            'service' => -1,
            'years' => 0,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'petrol_consumption', 'petrol_price', 'gas_consumption', 'gas_price',
                'install_cost', 'annual_km', 'service', 'years',
            ]);
    }
}
