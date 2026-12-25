<?php

namespace Tests\Feature\Admin;

use App\Post;
use App\Report;
use App\Services\ReportService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Все чекбоксы админки должны выглядеть единообразно — на общем классе .admin-check
 * (пастельная лаванда с обводкой). Раньше часть форм выводила «голые» input[type=checkbox]:
 * «Оформление», «Страницы», «Пользователи», «Жалоба» — они рисовались системным браузерным чекбоксом.
 * Исключение — скрытый input внутри компонента-тумблера .admin-switch.
 */
class AdminCheckboxMarkupTest extends TestCase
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

    public function test_every_admin_checkbox_uses_the_shared_checkbox_class(): void
    {
        $post = Post::factory()->for($this->admin)->create(['name' => 'Публикация', 'title' => 'Публикация']);
        $reporter = User::factory()->create(['username' => 'a.vetrova', 'email' => 'vetrova@example.com']);
        $report = app(ReportService::class)->create($reporter, 'post', $post->id, 'spam', 'Спам');

        $urls = [
            route('admin.content'),
            route('admin.pages'),
            route('admin.users.create'),
            route('admin.user.edit', ['username' => $this->admin->username]),
            route('admin.reports.show', ['report' => $report->id]),
        ];

        foreach ($urls as $url) {
            $html = $this->actingAs($this->admin)->get($url)->assertOk()->getContent();

            $dom = new \DOMDocument();
            libxml_use_internal_errors(true);
            $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
            libxml_clear_errors();
            $xpath = new \DOMXPath($dom);

            $plain = $xpath->query(
                '//input[@type="checkbox" and not(contains(concat(" ", normalize-space(@class), " "), " admin-check ")) and not(ancestor::label[contains(concat(" ", normalize-space(@class), " "), " admin-switch ")])]'
            );

            $this->assertSame(0, $plain->length, 'Чекбокс без класса .admin-check на ' . $url);
        }
    }
}
