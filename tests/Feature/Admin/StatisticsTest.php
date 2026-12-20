<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StatisticsTest extends TestCase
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
            'avatar' => '/images/admin/avatar-orlov.jpg',
            'public' => true,
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    public function test_statistics_renders_kpi_attendance_traffic_popular_posts_and_devices(): void
    {
        $this->actingAs($this->admin)->get(route('admin.statistics'))
            ->assertOk()
            ->assertSeeInOrder(['href="' . route('admin.statistics') . '"', 'admin-nav__link is-active'], false)
            ->assertSee('14–20 дек 2026')
            ->assertSee('Скачать отчёт')
            ->assertSee('Посетители')
            ->assertSee('24 860')
            ->assertSee('+12%')
            ->assertSee('Просмотры')
            ->assertSee('78 420')
            ->assertSee('+18%')
            ->assertSee('Новые участники')
            ->assertSee('348')
            ->assertSee('+8%')
            ->assertSee('Среднее время')
            ->assertSee('3 мин 42 с')
            ->assertSee('+5%')
            ->assertSee('Посещаемость')
            ->assertSee('Эта неделя')
            ->assertSee('Прошлая')
            ->assertSee('14 дек')
            ->assertSee('20 дек')
            ->assertSee('6 000')
            ->assertSee('Источники трафика')
            ->assertSee('100%')
            ->assertSee('Поиск')
            ->assertSee('46%')
            ->assertSee('Прямые')
            ->assertSee('26%')
            ->assertSee('Соцсети')
            ->assertSee('18%')
            ->assertSee('Ссылки')
            ->assertSee('10%')
            ->assertSee('admin-donut__segment', false)
            ->assertSee('#8250E8', false)
            ->assertSee('#149EEA', false)
            ->assertSee('#FF982B', false)
            ->assertSee('#12B8BC', false)
            ->assertSee('role="img"', false)
            ->assertSee('<desc', false)
            ->assertSee('admin-sr', false)
            ->assertSee('Популярные публикации')
            ->assertSee('Все публикации')
            ->assertSee('href="' . route('admin.posts') . '"', false)
            ->assertSee('BMW E46: на что смотреть')
            ->assertSee('Бортжурнал')
            ->assertSee('8 420')
            ->assertSee('326')
            ->assertSee('84')
            ->assertSee('По Карелии на машине')
            ->assertSee('Маршрут')
            ->assertSee('6 750')
            ->assertSee('284')
            ->assertSee('62')
            ->assertSee('Выбор зимних шин')
            ->assertSee('Статья')
            ->assertSee('5 180')
            ->assertSee('213')
            ->assertSee('48')
            ->assertSee('Первый сезон на MX-5')
            ->assertSee('4 360')
            ->assertSee('195')
            ->assertSee('37')
            ->assertSee('images/admin/post-1.jpg', false)
            ->assertSee('images/admin/post-4.jpg', false)
            ->assertSee('Устройства')
            ->assertSee('Смартфоны')
            ->assertSee('68%')
            ->assertSee('Компьютеры')
            ->assertSee('27%')
            ->assertSee('Планшеты')
            ->assertSee('5%')
            ->assertSee('role="progressbar"', false)
            ->assertSee('aria-valuenow="68"', false)
            ->assertSee('aria-valuenow="27"', false)
            ->assertSee('aria-valuenow="5"', false);
    }
}
