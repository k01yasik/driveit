<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class JournalsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'm.orlov',
            'email' => 'orlov@example.com',
            'email_verified_at' => now(),
        ]);
        DB::table('profiles')->insert([
            'user_id' => $this->admin->id,
            'avatar' => '/avatar.png',
            'public' => true,
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    public function test_journals_index_renders_demo_journals_with_tabs_filters_and_pagination(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.journals'));

        $response->assertOk()
            ->assertSee('Бортжурналы')
            ->assertSee('Создать бортжурнал')
            ->assertSee('admin-nav__link is-active', false)
            ->assertSee('href="' . route('admin.journals') . '"', false)
            ->assertSee('Поиск по авто или владельцу')
            ->assertSee('Все марки')
            ->assertSee('Все модели')
            ->assertSee('Год выпуска')
            ->assertSee('Фильтры')
            ->assertSee('Автомобиль')
            ->assertSee('Владелец')
            ->assertSee('Пробег')
            ->assertSee('Записей')
            ->assertSee('Последняя запись')
            ->assertSee('Статус')
            ->assertSee('BMW 330i E46')
            ->assertSee('2003 · 3.0 л')
            ->assertSee('Михаил Орлов')
            ->assertSee('218 400 км')
            ->assertSee('37')
            ->assertSee('Замена масла')
            ->assertSee('20 дек 2026')
            ->assertSee('Активен')
            ->assertSee('Audi A4 Avant')
            ->assertSee('2016 · 2.0 л')
            ->assertSee('Антон Соколов')
            ->assertSee('156 900 км')
            ->assertSee('32')
            ->assertSee('Продажа машины')
            ->assertSee('12 дек 2026')
            ->assertSee('В архиве')
            ->assertSee('На проверке')
            ->assertSee('Скрыт')
            ->assertSee('images/admin/journal-1.jpg', false)
            ->assertSee('images/admin/journal-8.jpg', false)
            ->assertSee('images/admin/avatar-orlov.jpg', false)
            ->assertSee('images/admin/avatar-sokolov.jpg', false)
            ->assertSee('data-admin-check-all', false)
            ->assertSee('data-admin-row-check', false)
            ->assertSee('aria-disabled="true"', false)
            ->assertSee('aria-label="Редактировать бортжурнал BMW 330i E46"', false)
            ->assertSee('1–8 из 86')
            ->assertSee('>86<', false)
            ->assertSee('>72<', false)
            ->assertSee('>4<', false)
            ->assertSee('>3<', false)
            ->assertSee('>7<', false);

        $response->assertViewHas('journals', fn (array $journals): bool => count($journals) === 8);
        $response->assertViewHas('tabs', function (array $tabs): bool {
            $byLabel = collect($tabs)->keyBy('label');

            return $byLabel['Все']['count'] === 86
                && $byLabel['Все']['active'] === true
                && $byLabel['Все']['href'] === route('admin.journals')
                && $byLabel['Активные']['count'] === 72
                && $byLabel['На проверке']['count'] === 4
                && $byLabel['Скрытые']['count'] === 3
                && $byLabel['В архиве']['count'] === 7
                && empty($byLabel['Активные']['href'])
                && empty($byLabel['В архиве']['href']);
        });
    }
}
