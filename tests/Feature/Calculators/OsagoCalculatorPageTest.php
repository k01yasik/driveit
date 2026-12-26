<?php

declare(strict_types=1);

namespace Tests\Feature\Calculators;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OsagoCalculatorPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Значение территории для формы: «индекс региона:индекс территории».
     */
    private function territory(string $regionName, string $territoryName): string
    {
        foreach (config('calculators.osago.territories') as $ri => $region) {
            if ($region['region'] !== $regionName) {
                continue;
            }
            foreach ($region['territories'] as $ti => $territory) {
                if ($territory['name'] === $territoryName) {
                    return $ri . ':' . $ti;
                }
            }
        }

        $this->fail('Территория не найдена: ' . $regionName . ' / ' . $territoryName);
    }

    public function test_page_renders_form_disclaimer_and_seo_markup(): void
    {
        $this->get(route('calculators.osago'))
            ->assertOk()
            ->assertSee('<title>Калькулятор ОСАГО', false)
            ->assertSee('<h1>Калькулятор ОСАГО', false)
            ->assertSee('name="territory"', false)
            ->assertSee('name="kbm_class"', false)
            ->assertSee('name="age_band"', false)
            ->assertSee('name="exp_band"', false)
            ->assertSee('name="restricted"', false)
            ->assertSee('name="power"', false)
            ->assertSee('name="season"', false)
            ->assertSee('Москва')
            ->assertSee('Новосибирск')
            ->assertSee('Расчёт носит справочный характер')
            ->assertSee('не является офертой')
            ->assertSee('application/ld+json', false)
            ->assertSee('WebApplication')
            ->assertSee('FAQPage');
    }

    public function test_moscow_driver_policy_range_is_calculated_and_shown(): void
    {
        $this->post(route('calculators.osago'), [
            'territory' => $this->territory('Москва', 'Москва'),
            'kbm_class' => '4',
            'restricted' => '1',
            'age_band' => 4,
            'exp_band' => 6,
            'power' => 150,
            'season' => '',
        ])
            ->assertOk()
            ->assertSee('Москва')
            ->assertSee('3 314')
            ->assertSee('20 526')
            ->assertSee('1,8');
    }

    public function test_unrestricted_policy_is_calculated_and_shown(): void
    {
        $this->post(route('calculators.osago'), [
            'territory' => $this->territory('Москва', 'Москва'),
            'kbm_class' => '13',
            'restricted' => '0',
            'power' => 150,
            'season' => '',
        ])
            ->assertOk()
            ->assertSee('13 034')
            ->assertSee('80 731')
            ->assertSee('3,16');
    }

    public function test_invalid_payload_is_rejected(): void
    {
        $this->postJson(route('calculators.osago'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['territory', 'kbm_class', 'restricted', 'power']);

        $this->postJson(route('calculators.osago'), [
            'territory' => '999:999',
            'kbm_class' => '99',
            'restricted' => '1',
            'age_band' => 9,
            'exp_band' => 9,
            'power' => 0,
            'season' => 2,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['territory', 'kbm_class', 'age_band', 'exp_band', 'power', 'season']);
    }

    public function test_age_and_experience_are_required_for_restricted_policy(): void
    {
        $this->postJson(route('calculators.osago'), [
            'territory' => $this->territory('Москва', 'Москва'),
            'kbm_class' => '4',
            'restricted' => '1',
            'power' => 150,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['age_band', 'exp_band']);
    }
}
