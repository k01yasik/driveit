<?php

namespace Tests\Feature\Admin;

use App\Support\AdminNav;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Навигация и кнопки админки по итогам UI/UX-аудита:
 *  - M12: нулевой бейдж «Комментарии 0» в меню (шум) и дубли иконок (Обзор/Категории — grid,
 *    Публикации/Страницы — file-text, Оформление/SEO — globe);
 *  - L6: в «Статистике» оранжевая primary-кнопка «Скачать отчёт» перетягивала внимание
 *    с «Применить».
 */
class AdminNavPolishTest extends TestCase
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

    public function test_zero_count_badge_is_not_rendered_in_navigation(): void
    {
        $this->actingAs($this->admin)->get(route('admin.index'))
            ->assertOk()
            ->assertDontSee('admin-nav__count', false);
    }

    public function test_navigation_icons_are_unique(): void
    {
        $this->actingAs($this->admin);

        $icons = array_column(AdminNav::items(), 'icon');
        $duplicates = array_keys(array_filter(array_count_values($icons), static fn (int $count): bool => $count > 1));

        $this->assertSame([], array_values($duplicates), 'В меню повторяются иконки: ' . implode(', ', $duplicates));
    }

    public function test_statistics_apply_button_is_primary_and_export_is_secondary(): void
    {
        $html = $this->actingAs($this->admin)->get(route('admin.statistics'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<a[^>]+admin-btn--secondary[^>]+href="[^"]*statistics\/export[^"]*"/',
            $html,
            '«Скачать отчёт» должна быть вторичной кнопкой — иначе перетягивает внимание с «Применить»'
        );
        $this->assertMatchesRegularExpression(
            '/<button[^>]+admin-btn--primary[^>]*>\s*Применить/',
            $html,
            '«Применить» — главное действие фильтра, кнопка primary'
        );
    }
}
