<?php

namespace Tests\Feature\Admin;

use App\Post;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Сводная страница «Модерация» (/admin/moderation):
 * - один h1 (лейаут уже рисует .admin-page-head из admin-title, вьюха больше не дублирует),
 *   подзаголовок живёт в .admin-page-toolbar;
 * - пункт «Модерация» есть в боковом меню, активен на своей странице и показывает
 *   суммарный счётчик ожидающих проверки (посты + комментарии + бортжурналы + жалобы).
 */
class ModerationHubTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'moderation.admin',
            'email' => 'moderation.admin@example.com',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    public function test_moderation_page_has_single_heading_subtitle_and_queue_sections(): void
    {
        $html = $this->actingAs($this->admin)
            ->get(route('admin.moderation'))
            ->assertOk()
            ->getContent();

        $xpath = $this->xpath($html);

        $h1 = $xpath->query('//h1');
        $this->assertSame(1, $h1->length, 'На странице должен быть ровно один h1');
        $this->assertSame('Модерация', trim($h1->item(0)->textContent));
        $this->assertSame(
            1,
            $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " admin-page-head ")]')->length,
            'Шапка страницы должна быть одна (её рисует layouts.admin)'
        );

        $subtitle = $xpath->query(
            '//div[contains(@class,"admin-page-toolbar")]//p[contains(@class,"admin-page-subtitle")]'
        );
        $this->assertSame(1, $subtitle->length, 'Подзаголовок должен быть в .admin-page-toolbar');
        $this->assertSame('Все очереди проверки контента в одном месте.', trim($subtitle->item(0)->textContent));

        // Четыре очереди со ссылками.
        $sections = $xpath->query('//section[contains(@class,"admin-panel")]');
        $this->assertSame(4, $sections->length, 'Ожидаются четыре очереди модерации');
        $links = [];
        foreach ($sections as $section) {
            $links[] = $xpath->query('.//a[contains(@class,"admin-btn")]', $section)->item(0)->getAttribute('href');
        }
        $this->assertSame([
            route('admin.posts', ['moderation' => 'pending']),
            route('admin.comments.unpublished'),
            route('admin.journals', ['status' => 'pending']),
            route('admin.reports', ['status' => 'new']),
        ], $links);
    }

    public function test_sidebar_has_moderation_item_with_pending_counter(): void
    {
        // Пусто очередей — пункт есть, активен, без счётчика.
        $html = $this->actingAs($this->admin)
            ->get(route('admin.moderation'))
            ->assertOk()
            ->getContent();
        $xpath = $this->xpath($html);

        $link = $xpath->query('//a[@href="' . route('admin.moderation') . '"][contains(@class,"admin-nav__link")]');
        $this->assertSame(1, $link->length, 'В боковом меню нет пункта «Модерация»');
        $this->assertSame('Модерация', trim($link->item(0)->textContent));
        $this->assertContains('is-active', preg_split('/\s+/', (string) $link->item(0)->getAttribute('class')));
        $this->assertSame('page', $link->item(0)->getAttribute('aria-current'));
        $this->assertSame(1, $xpath->query('.//span[contains(@class,"admin-nav__icon")]/svg[@data-icon="clipboard-check"]', $link->item(0))->length);
        $this->assertSame(0, $xpath->query('.//span[contains(@class,"admin-nav__count")]', $link->item(0))->length, 'Без очередей счётчика быть не должно');

        // Добавляем по одному ожидающему в каждую очередь.
        $post = Post::factory()->for($this->admin)->create([
            'name' => 'Пост на модерации',
            'title' => 'Пост на модерации',
            'slug' => 'moderated-post',
            'is_published' => false,
            'moderation_status' => Post::MODERATION_PENDING,
        ]);
        DB::table('comments')->insert([
            'user_id' => $this->admin->id,
            'post_id' => $post->id,
            'message' => 'Комментарий на проверке',
            'is_verified' => false,
            'status' => 'pending',
            'level' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('cars')->insert([
            'user_id' => $this->admin->id,
            'make' => 'BMW',
            'model' => '330i',
            'journal_status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('reports')->insert([
            'user_id' => $this->admin->id,
            'reportable_type' => Post::class,
            'reportable_id' => $post->id,
            'reason' => 'spam',
            'status' => 'new',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $html = $this->actingAs($this->admin)
            ->get(route('admin.index'))
            ->assertOk()
            ->getContent();
        $xpath = $this->xpath($html);

        $link = $xpath->query('//a[@href="' . route('admin.moderation') . '"][contains(@class,"admin-nav__link")]');
        $this->assertSame(1, $link->length, 'Пункт «Модерация» должен быть в меню на всех страницах админки');
        $count = $xpath->query('.//span[contains(@class,"admin-nav__count")][contains(@class,"admin-nav__count--alert")]', $link->item(0));
        $this->assertSame(1, $count->length, 'У пункта «Модерация» должен быть оранжевый счётчик ожидающих');
        $this->assertSame('4', trim($count->item(0)->textContent));
    }

    private function xpath(string $html): \DOMXPath
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        return new \DOMXPath($dom);
    }
}
