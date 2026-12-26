<?php

declare(strict_types=1);

namespace Tests\Feature\Calculators;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeasingCalculatorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_renders_form_disclaimer_and_seo_markup(): void
    {
        $this->get(route('calculators.leasing'))
            ->assertOk()
            ->assertSee('<title>Калькулятор лизинга', false)
            ->assertSee('<h1>Калькулятор лизинга', false)
            ->assertSee('name="price"', false)
            ->assertSee('name="advance"', false)
            ->assertSee('name="term"', false)
            ->assertSee('name="rate"', false)
            ->assertSee('name="buyout"', false)
            ->assertSee('name="compare_rate"', false)
            ->assertSee('Расчёт носит справочный характер')
            ->assertSee('не является офертой')
            ->assertSee('application/ld+json', false)
            ->assertSee('WebApplication')
            ->assertSee('FAQPage');
    }

    public function test_leasing_payment_and_markup_are_calculated_and_shown(): void
    {
        $this->post(route('calculators.leasing'), [
            'price' => 1500000,
            'advance' => 20,
            'term' => 36,
            'rate' => 15,
            'buyout' => 10,
        ])
            ->assertOk()
            ->assertSee('38 274')
            ->assertSee('327 849')
            ->assertSee('21,86')
            ->assertSee('7,29')
            ->assertSee('1 827 849');
    }

    public function test_comparison_with_credit_is_shown_when_compare_rate_is_given(): void
    {
        $this->post(route('calculators.leasing'), [
            'price' => 1500000,
            'advance' => 20,
            'term' => 36,
            'rate' => 15,
            'buyout' => 10,
            'compare_rate' => 20,
        ])
            ->assertOk()
            ->assertSee('Сравнение с автокредитом')
            ->assertSee('44 596')
            ->assertSee('1 905 467')
            ->assertSee('405 467')
            ->assertSee('38 274');
    }

    public function test_invalid_payload_is_rejected(): void
    {
        $this->postJson(route('calculators.leasing'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['price', 'advance', 'term', 'rate', 'buyout']);

        $this->postJson(route('calculators.leasing'), [
            'price' => 0,
            'advance' => 95,
            'term' => 3,
            'rate' => 80,
            'buyout' => 60,
            'compare_rate' => 80,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['price', 'advance', 'term', 'rate', 'buyout', 'compare_rate']);
    }
}
