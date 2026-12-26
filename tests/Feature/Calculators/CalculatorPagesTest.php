<?php

declare(strict_types=1);

namespace Tests\Feature\Calculators;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalculatorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_customs_and_utilization_calculators(): void
    {
        $this->get(route('calculators.index'))
            ->assertOk()
            ->assertSee('<title>Автомобильные калькуляторы', false)
            ->assertSee('Калькулятор растаможки')
            ->assertSee(route('calculators.customs'), false)
            ->assertSee('Калькулятор утильсбора')
            ->assertSee(route('calculators.utilization'), false)
            ->assertSee('Калькулятор транспортного налога')
            ->assertSee(route('calculators.transport-tax'), false)
            ->assertSee('Калькулятор ОСАГО')
            ->assertSee(route('calculators.osago'), false)
            ->assertSee('Калькулятор автокредита')
            ->assertSee(route('calculators.credit'), false)
            ->assertSee('Калькулятор лизинга')
            ->assertSee(route('calculators.leasing'), false)
            ->assertSee('Калькулятор шин')
            ->assertSee(route('calculators.tires'), false)
            ->assertSee('Калькулятор дисков')
            ->assertSee(route('calculators.disks'), false)
            ->assertSee('Калькулятор расхода топлива')
            ->assertSee(route('calculators.fuel'), false)
            ->assertSee('Калькулятор стоимости владения')
            ->assertSee(route('calculators.ownership'), false)
            ->assertSee('Калькулятор окупаемости ГБО')
            ->assertSee(route('calculators.gbo'), false)
            ->assertSee('Калькулятор стоимости ТО')
            ->assertSee(route('calculators.service'), false)
            ->assertSee('rd-friends-crumbs', false);
    }

    public function test_customs_card_uses_side_view_car_icon(): void
    {
        // Иконка автомобиля у карточки растаможки — легковой профиль сбоку (капот, наклонное
        // лобовое, плоская крыша, багажник, два колеса), а не старая трапеция на балке.
        $html = $this->get(route('calculators.index'))->assertOk()->getContent();

        $this->assertStringContainsString('rd-icon--car', $html);
        $this->assertStringContainsString('M3 17.2V14.6C3 13.9 3.5 13.4 4.2 13.4L6.2 13.2L8.4 9.9H12.6L15.4 13', $html);
        $this->assertStringContainsString('<circle cx="7.6" cy="17" r="2"/>', $html);
        $this->assertStringContainsString('<circle cx="16.4" cy="17" r="2"/>', $html);
        $this->assertStringNotContainsString('M4.6 16v-2.6l2-4.9h10.8l2 4.9V16', $html);
    }

    public function test_sitemap_includes_calculator_pages(): void
    {
        $base = rtrim((string) config('app.url'), '/');

        $response = $this->get(route('sitemap'))->assertOk();

        $response->assertSee($base . route('calculators.index', [], false), false);
        $response->assertSee($base . route('calculators.customs', [], false), false);
        $response->assertSee($base . route('calculators.utilization', [], false), false);
        $response->assertSee($base . route('calculators.transport-tax', [], false), false);
        $response->assertSee($base . route('calculators.osago', [], false), false);
        $response->assertSee($base . route('calculators.credit', [], false), false);
        $response->assertSee($base . route('calculators.leasing', [], false), false);
        $response->assertSee($base . route('calculators.tires', [], false), false);
        $response->assertSee($base . route('calculators.disks', [], false), false);
        $response->assertSee($base . route('calculators.fuel', [], false), false);
        $response->assertSee($base . route('calculators.ownership', [], false), false);
        $response->assertSee($base . route('calculators.gbo', [], false), false);
        $response->assertSee($base . route('calculators.service', [], false), false);
    }

    public function test_calculator_routes_have_seo_rows(): void
    {
        foreach ([
            'calculators.index',
            'calculators.customs',
            'calculators.utilization',
            'calculators.transport-tax',
            'calculators.osago',
            'calculators.credit',
            'calculators.leasing',
            'calculators.tires',
            'calculators.disks',
            'calculators.fuel',
            'calculators.ownership',
            'calculators.gbo',
            'calculators.service',
        ] as $routeName) {
            $this->assertDatabaseHas('seo', ['route_name' => $routeName]);
        }
    }
}
