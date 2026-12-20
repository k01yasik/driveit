<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();

        $id = DB::table('users')->insertGetId([
            'username' => 'm.orlov',
            'email' => 'orlov@example.com',
            'email_verified_at' => now(),
            'password' => bcrypt('secret'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('profiles')->insert([
            'user_id' => $id, 'avatar' => '/images/admin/avatar-orlov.jpg', 'public' => true,
            'first_name' => 'Михаил', 'last_name' => 'Орлов',
        ]);
        $this->admin = User::findOrFail($id);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    public function test_reports_page_renders_tabs_filters_and_demo_rows(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.reports'));

        $response->assertOk()
            ->assertSee('admin-nav__link is-active', false)
            ->assertSee('Жалобы')
            ->assertSee('Начать проверку')
            ->assertSee('admin-table--detailed', false)
            ->assertSee('<table', false)
            ->assertSee('<thead', false)
            ->assertSee('Поиск по тексту жалобы')
            ->assertSee('Все причины')
            ->assertSee('Все типы')
            ->assertSee('За всё время')
            ->assertSee('Фильтры')
            ->assertSee('Все')
            ->assertSee('Новые')
            ->assertSee('Подтверждённые')
            ->assertSee('Отклонённые')
            ->assertSee('admin-tabs__count--alert', false);

        foreach ([
            ['Спам', 'Ссылка на магазин в ответе', 'Замена тормозных дисков', 'Комментарий', 'Михаил Орлов', '20 дек 2026', '14:42', 'Новая'],
            ['Оскорбление', 'Грубость в адрес автора', 'BMW E46: на что смотреть', 'Комментарий', 'Алина Ветрова', '20 дек 2026', '13:58', 'Новая'],
            ['Ошибка в маршруте', 'Проезд через мост закрыт', 'По Карелии', 'Маршрут', 'Павел Морозов', '20 дек 2026', '12:15', 'Новая'],
            ['Чужие фотографии', 'Мои снимки без разрешения', 'Первый сезон на MX-5', 'Бортжурнал', 'Мария Белова', '20 дек 2026', '10:30', 'На проверке'],
            ['Скрытая реклама', 'Промокод в тексте статьи', 'Выбор зимних шин', 'Статья', 'Денис Котов', '19 дек 2026', '18:24', 'Подтверждена'],
            ['Дубликат', 'Маршрут уже публиковали', 'Чуйский тракт', 'Маршрут', 'Иван Крылов', '19 дек 2026', '16:40', 'Отклонена'],
        ] as $row) {
            $response->assertSeeInOrder($row);
        }

        $response->assertSee('images/admin/report-1.jpg', false)
            ->assertSee('images/admin/avatar-orlov.jpg', false)
            ->assertSee('images/admin/avatar-krylov.jpg', false)
            ->assertSee('1–6 из 48')
            ->assertSee('aria-label="Просмотреть обращение"', false)
            ->assertSee('Открыть обращение');
    }
}
