<?php

declare(strict_types=1);

namespace Tests\Feature\Calculators;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TireCalculatorPageTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $new = [], array $stock = []): array
    {
        return array_merge([
            'stock_width' => 205,
            'stock_aspect' => 55,
            'stock_diameter' => 16,
            'new_width' => 215,
            'new_aspect' => 55,
            'new_diameter' => 16,
        ], $stock, $new);
    }

    public function test_page_renders_form_disclaimer_and_seo_markup(): void
    {
        $this->get(route('calculators.tires'))
            ->assertOk()
            ->assertSee('<title>Калькулятор шин', false)
            ->assertSee('<h1>Калькулятор шин', false)
            ->assertSee('name="stock_width"', false)
            ->assertSee('name="stock_aspect"', false)
            ->assertSee('name="stock_diameter"', false)
            ->assertSee('name="new_width"', false)
            ->assertSee('name="new_aspect"', false)
            ->assertSee('name="new_diameter"', false)
            ->assertSee('205/55 R16')
            ->assertSee('Расчёт носит справочный характер')
            ->assertSee('не является офертой')
            ->assertSee('application/ld+json', false)
            ->assertSee('WebApplication')
            ->assertSee('FAQPage');
    }

    public function test_similar_size_is_calculated_and_within_norm(): void
    {
        $this->post(route('calculators.tires'), $this->payload())
            ->assertOk()
            ->assertSee('205/55 R16')
            ->assertSee('215/55 R16')
            ->assertSee('631,9')
            ->assertSee('642,9')
            ->assertSee('+11,0')
            ->assertSee('1,74')
            ->assertSee('+5,5')
            ->assertSee('101,74')
            ->assertSee('В пределах допустимого')
            ->assertSee('5,5–7,5');
    }

    public function test_taller_size_exceeds_norm(): void
    {
        $this->post(route('calculators.tires'), $this->payload(['new_aspect' => 60]))
            ->assertOk()
            ->assertSee('215/60 R16')
            ->assertSee('+32,5')
            ->assertSee('5,14')
            ->assertSee('+16,3')
            ->assertSee('105,14')
            ->assertSee('превышает допустимые')
            ->assertSee('2 087');
    }

    public function test_narrower_size_shows_negative_width_and_clearance(): void
    {
        $this->post(route('calculators.tires'), $this->payload(['new_width' => 195, 'new_aspect' => 60]))
            ->assertOk()
            ->assertSee('195/60 R16')
            ->assertSee('−10,0')
            ->assertSee('1,35')
            ->assertSee('5,0–7,0');
    }

    public function test_invalid_payload_is_rejected(): void
    {
        $this->postJson(route('calculators.tires'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'stock_width', 'stock_aspect', 'stock_diameter',
                'new_width', 'new_aspect', 'new_diameter',
            ]);

        $this->postJson(route('calculators.tires'), $this->payload([
            'new_width' => 50,
            'new_aspect' => 150,
            'new_diameter' => 30,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['new_width', 'new_aspect', 'new_diameter']);
    }
}
