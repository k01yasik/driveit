<?php

declare(strict_types=1);

namespace Tests\Feature\Calculators;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiskCalculatorPageTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $new = [], array $stock = []): array
    {
        return array_merge([
            'stock_j' => 6.5,
            'stock_et' => 45,
            'stock_d' => 16,
            'stock_pcd' => '5x114.3',
            'stock_dia' => 60.1,
            'new_j' => 7.0,
            'new_et' => 45,
            'new_d' => 16,
            'new_pcd' => '5x114.3',
            'new_dia' => 60.1,
        ], $stock, $new);
    }

    public function test_page_renders_form_disclaimer_and_seo_markup(): void
    {
        $this->get(route('calculators.disks'))
            ->assertOk()
            ->assertSee('<title>Калькулятор дисков', false)
            ->assertSee('<h1>Калькулятор дисков', false)
            ->assertSee('name="stock_j"', false)
            ->assertSee('name="stock_et"', false)
            ->assertSee('name="stock_d"', false)
            ->assertSee('name="stock_pcd"', false)
            ->assertSee('name="stock_dia"', false)
            ->assertSee('name="new_j"', false)
            ->assertSee('name="new_et"', false)
            ->assertSee('name="new_d"', false)
            ->assertSee('name="new_pcd"', false)
            ->assertSee('name="new_dia"', false)
            ->assertSee('Расчёт носит справочный характер')
            ->assertSee('не является офертой')
            ->assertSee('application/ld+json', false)
            ->assertSee('WebApplication')
            ->assertSee('FAQPage');
    }

    public function test_wider_disk_with_same_offset_is_accepted(): void
    {
        $this->post(route('calculators.disks'), $this->payload())
            ->assertOk()
            ->assertSee('Диск подходит')
            ->assertSee('177,8')
            ->assertSee('+6,35')
            ->assertSee('12,7')
            ->assertSee('195–255')
            ->assertSee('5×114,3');
    }

    public function test_big_offset_shift_is_warned(): void
    {
        $this->post(route('calculators.disks'), $this->payload([
            'new_j' => 8.0,
            'new_et' => 30,
        ]))
            ->assertOk()
            ->assertSee('+34,05')
            ->assertSee('68,1')
            ->assertSee('превышает допустимые')
            ->assertSee('225–295')
            ->assertDontSee('Диск не подойдёт');
    }

    public function test_pcd_mismatch_fails(): void
    {
        $this->post(route('calculators.disks'), $this->payload(['new_pcd' => '5x120']))
            ->assertOk()
            ->assertSee('Диск не подойдёт')
            ->assertSee('5×120')
            ->assertSee('не совпадает');
    }

    public function test_smaller_center_bore_fails(): void
    {
        $this->post(route('calculators.disks'), $this->payload(['new_dia' => 56.1]))
            ->assertOk()
            ->assertSee('Диск не подойдёт')
            ->assertSee('меньше ступицы')
            ->assertSee('56,1');
    }

    public function test_larger_center_bore_needs_rings(): void
    {
        $this->post(route('calculators.disks'), $this->payload(['new_dia' => 66.1]))
            ->assertOk()
            ->assertSee('Диск подходит')
            ->assertSee('кольца')
            ->assertSee('66,1');
    }

    public function test_pcd_with_comma_and_star_is_accepted(): void
    {
        $this->post(route('calculators.disks'), $this->payload([
            'stock_pcd' => '5*114,3',
            'new_pcd' => '5х114,3',
        ]))
            ->assertOk()
            ->assertSee('Диск подходит')
            ->assertSee('5×114,3');
    }

    public function test_invalid_payload_is_rejected(): void
    {
        $this->postJson(route('calculators.disks'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'stock_j', 'stock_et', 'stock_d', 'stock_pcd', 'stock_dia',
                'new_j', 'new_et', 'new_d', 'new_pcd', 'new_dia',
            ]);

        $this->postJson(route('calculators.disks'), $this->payload([
            'new_j' => 2,
            'new_et' => 200,
            'new_d' => 30,
            'new_pcd' => 'пять на сто',
            'new_dia' => 10,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['new_j', 'new_et', 'new_d', 'new_pcd', 'new_dia']);
    }
}
