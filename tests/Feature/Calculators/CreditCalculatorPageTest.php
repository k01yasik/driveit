<?php

declare(strict_types=1);

namespace Tests\Feature\Calculators;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditCalculatorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_renders_form_disclaimer_and_seo_markup(): void
    {
        $this->get(route('calculators.credit'))
            ->assertOk()
            ->assertSee('<title>Калькулятор автокредита', false)
            ->assertSee('<h1>Калькулятор автокредита', false)
            ->assertSee('name="price"', false)
            ->assertSee('name="advance"', false)
            ->assertSee('name="term"', false)
            ->assertSee('name="rate"', false)
            ->assertSee('name="payment_type"', false)
            ->assertSee('name="compare_rate"', false)
            ->assertSee('name="compare_buyout"', false)
            ->assertSee('Расчёт носит справочный характер')
            ->assertSee('не является офертой')
            ->assertSee('application/ld+json', false)
            ->assertSee('WebApplication')
            ->assertSee('FAQPage');
    }

    public function test_annuity_credit_is_calculated_and_shown(): void
    {
        $this->post(route('calculators.credit'), [
            'price' => 1500000,
            'advance' => 20,
            'term' => 60,
            'rate' => 20,
            'payment_type' => 'annuity',
        ])
            ->assertOk()
            ->assertSee('31 793')
            ->assertSee('707 560')
            ->assertSee('1 907 560')
            ->assertSee('2 207 560');
    }

    public function test_differentiated_credit_is_calculated_and_shown(): void
    {
        $this->post(route('calculators.credit'), [
            'price' => 1500000,
            'advance' => 20,
            'term' => 60,
            'rate' => 20,
            'payment_type' => 'differentiated',
        ])
            ->assertOk()
            ->assertSee('40 000')
            ->assertSee('20 333')
            ->assertSee('610 000')
            ->assertSee('2 110 000');
    }

    public function test_comparison_with_leasing_is_shown_when_compare_rate_is_given(): void
    {
        $this->post(route('calculators.credit'), [
            'price' => 1500000,
            'advance' => 20,
            'term' => 36,
            'rate' => 20,
            'payment_type' => 'annuity',
            'compare_rate' => 15,
            'compare_buyout' => 10,
        ])
            ->assertOk()
            ->assertSee('Сравнение с лизингом')
            ->assertSee('44 596')
            ->assertSee('38 274')
            ->assertSee('327 849')
            ->assertSee('21,86');
    }

    public function test_comparison_is_hidden_without_compare_rate(): void
    {
        $this->post(route('calculators.credit'), [
            'price' => 1500000,
            'advance' => 20,
            'term' => 60,
            'rate' => 20,
            'payment_type' => 'annuity',
        ])
            ->assertOk()
            ->assertDontSee('Сравнение с лизингом');
    }

    public function test_invalid_payload_is_rejected(): void
    {
        $this->postJson(route('calculators.credit'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['price', 'advance', 'term', 'rate', 'payment_type']);

        $this->postJson(route('calculators.credit'), [
            'price' => 0,
            'advance' => 95,
            'term' => 3,
            'rate' => 80,
            'payment_type' => 'balloon',
            'compare_rate' => 80,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['price', 'advance', 'term', 'rate', 'payment_type', 'compare_rate']);
    }
}
