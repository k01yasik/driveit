<?php

declare(strict_types=1);

namespace Tests\Feature\Calculators;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnershipCalculatorPageTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'price' => 2000000,
            'years' => 5,
            'annual_km' => 15000,
            'consumption' => 8.5,
            'fuel_price' => 62,
            'residual' => 45,
            'insurance' => 60000,
            'service' => 40000,
            'other' => 25000,
        ], $overrides);
    }

    public function test_page_renders_form_disclaimer_and_seo_markup(): void
    {
        $this->get(route('calculators.ownership'))
            ->assertOk()
            ->assertSee('<title>Калькулятор стоимости владения', false)
            ->assertSee('<h1>Калькулятор стоимости владения', false)
            ->assertSee('name="price"', false)
            ->assertSee('name="years"', false)
            ->assertSee('name="annual_km"', false)
            ->assertSee('name="consumption"', false)
            ->assertSee('name="fuel_price"', false)
            ->assertSee('name="residual"', false)
            ->assertSee('name="insurance"', false)
            ->assertSee('name="service"', false)
            ->assertSee('name="other"', false)
            ->assertSee('Расчёт носит справочный характер')
            ->assertSee('не является офертой')
            ->assertSee('application/ld+json', false)
            ->assertSee('WebApplication')
            ->assertSee('FAQPage');
    }

    public function test_full_example_is_calculated_and_shown(): void
    {
        $this->post(route('calculators.ownership'), $this->payload())
            ->assertOk()
            ->assertSee('79 050')
            ->assertSee('204 050')
            ->assertSee('220 000')
            ->assertSee('424 050')
            ->assertSee('2 120 250')
            ->assertSee('28,27')
            ->assertSee('13,6')
            ->assertSee('900 000')
            ->assertSee('51,88');
    }

    public function test_three_year_example_is_calculated_and_shown(): void
    {
        $this->post(route('calculators.ownership'), $this->payload([
            'price' => 1500000,
            'years' => 3,
            'annual_km' => 20000,
            'consumption' => 7,
            'fuel_price' => 60,
            'residual' => 60,
            'insurance' => 50000,
            'service' => 30000,
            'other' => 20000,
        ]))
            ->assertOk()
            ->assertSee('84 000')
            ->assertSee('184 000')
            ->assertSee('384 000')
            ->assertSee('1 152 000')
            ->assertSee('19,2');
    }

    public function test_invalid_payload_is_rejected(): void
    {
        $this->postJson(route('calculators.ownership'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'price', 'years', 'annual_km', 'consumption', 'fuel_price',
                'residual', 'insurance', 'service', 'other',
            ]);

        $this->postJson(route('calculators.ownership'), $this->payload([
            'price' => 0,
            'years' => 0,
            'annual_km' => 0,
            'consumption' => 0,
            'fuel_price' => 0,
            'residual' => 150,
            'insurance' => -1,
            'service' => -1,
            'other' => -1,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'price', 'years', 'annual_km', 'consumption', 'fuel_price',
                'residual', 'insurance', 'service', 'other',
            ]);
    }
}
