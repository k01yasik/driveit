<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoutesTest extends TestCase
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

    public function test_routes_index_renders_demo_routes_with_view_toggle_filters_and_pagination(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.routes'));

        $response->assertOk()
            ->assertSee('Маршруты')
            ->assertSee('Создать маршрут')
            ->assertSee('admin-nav__link is-active', false)
            ->assertSee('href="' . route('admin.routes') . '"', false)
            ->assertSee('Поиск по названию или городу')
            ->assertSee('Все регионы')
            ->assertSee('Расстояние')
            ->assertSee('Тип дороги')
            ->assertSee('Фильтры')
            ->assertSee('Маршрут')
            ->assertSee('Автор')
            ->assertSee('Длина')
            ->assertSee('В пути')
            ->assertSee('Обновлён')
            ->assertSee('Статус')
            ->assertSee('По Карелии')
            ->assertSee('Сортавала — Лахденпохья')
            ->assertSee('Алина Ветрова')
            ->assertSee('43 км')
            ->assertSee('50 мин')
            ->assertSee('20 дек 2026')
            ->assertSee('На проверке')
            ->assertSee('Чуйский тракт')
            ->assertSee('Бийск — Кош-Агач')
            ->assertSee('9 ч 20 мин')
            ->assertSee('Опубликовано')
            ->assertSee('Золотое кольцо')
            ->assertSee('Черновик')
            ->assertSee('Балтийский берег')
            ->assertSee('Калининград — Балтийск')
            ->assertSee('Денис Котов')
            ->assertSee('48 км')
            ->assertSee('55 мин')
            ->assertSee('12 дек 2026')
            ->assertSee('В архиве')
            ->assertSee('images/admin/route-1.jpg', false)
            ->assertSee('images/admin/route-8.jpg', false)
            ->assertSee('images/admin/avatar-vetrova.jpg', false)
            ->assertSee('images/admin/avatar-kotov.jpg', false)
            ->assertSee('data-admin-check-all', false)
            ->assertSee('data-admin-row-check', false)
            ->assertSee('aria-disabled="true"', false)
            ->assertSee('aria-label="Список"', false)
            ->assertSee('aria-label="Карта"', false)
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('aria-label="Редактировать маршрут По Карелии"', false)
            ->assertSee('1–8 из 64')
            ->assertSee('>64<', false)
            ->assertSee('>48<', false)
            ->assertSee('>6<', false)
            ->assertSee('>7<', false)
            ->assertSee('>3<', false);

        $response->assertViewHas('routes', fn (array $routes): bool => count($routes) === 8);
        $response->assertViewHas('tabs', function (array $tabs): bool {
            $byLabel = collect($tabs)->keyBy('label');

            return $byLabel['Все']['count'] === 64
                && $byLabel['Все']['active'] === true
                && $byLabel['Все']['href'] === route('admin.routes')
                && $byLabel['Опубликовано']['count'] === 48
                && $byLabel['На проверке']['count'] === 6
                && $byLabel['Черновики']['count'] === 7
                && $byLabel['В архиве']['count'] === 3
                && empty($byLabel['Опубликовано']['href'])
                && empty($byLabel['В архиве']['href']);
        });
    }
}
