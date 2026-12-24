<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Таблицы «Категорий» и «Журнала действий» не были обёрнуты в .admin-table-wrap —
 * на мобильном таблица уезжала за экран и растягивала всю страницу
 * (Категории 703 px, Журнал 569 px оверфлоу при вьюпорте 390).
 */
class AdminMobileTablesTest extends TestCase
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

    public function test_categories_table_is_wrapped_in_scroll_container(): void
    {
        $this->actingAs($this->admin)->get(route('admin.categories'))
            ->assertOk()
            ->assertSee('admin-table-wrap', false);
    }

    public function test_logs_table_is_wrapped_in_scroll_container(): void
    {
        $this->actingAs($this->admin)->get(route('admin.logs'))
            ->assertOk()
            ->assertSee('admin-table-wrap', false);
    }
}
