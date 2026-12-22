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

    public function test_reports_page_shows_honest_empty_state_without_demo_rows(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.reports'));

        $response->assertOk()
            ->assertSee('admin-nav__link is-active', false)
            ->assertSee('Жалобы')
            ->assertSee('admin-table--detailed', false)
            ->assertSee('Поиск по тексту жалобы')
            ->assertSee('Все причины')
            ->assertSee('Все типы')
            ->assertSee('За всё время')
            ->assertSee('Все')
            ->assertSee('Новые')
            ->assertSee('Подтверждённые')
            ->assertSee('Отклонённые')
            ->assertSee('Жалоб пока нет')
            ->assertDontSee('Спам')
            ->assertDontSee('Ссылка на магазин в ответе')
            ->assertDontSee('images/admin/report-1.jpg', false)
            ->assertDontSee('1–6 из 48')
            ->assertDontSee('Начать проверку')
            ->assertDontSee('admin-tabs__count--alert', false)
            ->assertViewHas('reports', [])
            ->assertViewHas('tabs', function (array $tabs): bool {
                return collect($tabs)->every(fn (array $tab): bool => $tab['count'] === 0);
            });
    }
}
