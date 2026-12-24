<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Оставшиеся пункты аудита админки:
 *  - M8: «Сохранить изменения» в «Настройках» уезжает при скролле, тумблеры выглядят
 *    мгновенными, нет индикации несохранённых изменений;
 *  - M9: в «Оформлении» путь к баннеру вводится руками, без выбора из медиатеки и превью;
 *  - M12: меню из 18 пунктов без группировки;
 *  - L4: колонки-иконки в таблице без подсказки (title).
 */
class AdminStage6Test extends TestCase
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

    public function test_settings_form_tracks_unsaved_changes_and_explains_save_model(): void
    {
        $html = $this->actingAs($this->admin)->get(route('admin.settings'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<form[^>]*data-dirty-guard/', $html, 'Форма настроек без data-dirty-guard');
        $this->assertStringContainsString('data-dirty-hint', $html, 'Нет индикатора несохранённых изменений');
        $this->assertStringContainsString(
            'после нажатия «Сохранить изменения»',
            $html,
            'Тумблеры выглядят мгновенными — нужна подпись про модель сохранения'
        );
    }

    public function test_content_page_tracks_unsaved_changes(): void
    {
        $html = $this->actingAs($this->admin)->get(route('admin.content'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<form[^>]*data-dirty-guard/', $html);
        $this->assertStringContainsString('data-dirty-hint', $html);
    }

    public function test_banner_image_is_a_media_picker_with_preview(): void
    {
        $html = $this->actingAs($this->admin)->get(route('admin.content'))->assertOk()->getContent();

        $this->assertStringContainsString('admin-media-picker', $html, 'Нет медиа-пикера для баннера');
        $this->assertMatchesRegularExpression('/<select[^>]*name="banner_image"/', $html, 'Баннер всё ещё вводится текстом');
        $this->assertMatchesRegularExpression('/<img[^>]*class="admin-media-picker__preview"/', $html, 'Нет превью выбранного изображения');
        $this->assertStringContainsString('images/rd/photo/hero-mountains.webp', $html, 'Нет стандартного баннера в списке');
        $this->assertStringContainsString(route('admin.media'), $html, 'Нет ссылки на загрузку в «Медиафайлы»');
    }

    public function test_navigation_is_grouped(): void
    {
        $html = $this->actingAs($this->admin)->get(route('admin.index'))->assertOk()->getContent();

        foreach (['Контент', 'Сообщество', 'Система'] as $group) {
            $this->assertStringContainsString(
                '<div class="admin-nav-group">' . $group . '</div>',
                $html,
                "В меню нет группы «{$group}»"
            );
        }

        $content = strpos($html, 'admin-nav-group">Контент');
        $community = strpos($html, 'admin-nav-group">Сообщество');
        $system = strpos($html, 'admin-nav-group">Система');
        $this->assertTrue($content < $community && $community < $system, 'Группы меню должны идти в порядке Контент → Сообщество → Система');
    }

    public function test_posts_table_icon_columns_have_tooltips(): void
    {
        $html = $this->actingAs($this->admin)->get(route('admin.posts'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<a[^>]*aria-label="Просмотры"[^>]*title="Просмотры"|<a[^>]*title="Просмотры"[^>]*aria-label="Просмотры"/', $html);
        $this->assertMatchesRegularExpression('/<a[^>]*aria-label="Комментарии"[^>]*title="Комментарии"|<a[^>]*title="Комментарии"[^>]*aria-label="Комментарии"/', $html);
    }

    public function test_admin_views_do_not_print_raw_iso_dates(): void
    {
        $offenders = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views/admin')));
        foreach ($files as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $source = (string) file_get_contents($file->getPathname());
            if (preg_match('/\{\{\s*\$[A-Za-z_]+->(created_at|updated_at)\s*\}\}/', $source)
                || preg_match('/\{\{\s*\$[A-Za-z_]+->getRawOriginal\(\'(created_at|updated_at)\'\)\s*\}\}/', $source)) {
                $offenders[] = str_replace(resource_path('views/'), '', $file->getPathname());
            }
        }

        $this->assertSame([], $offenders, 'Сырые ISO-даты в админ-вьюхах: ' . implode(', ', $offenders));
    }
}
