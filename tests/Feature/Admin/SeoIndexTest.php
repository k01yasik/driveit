<?php

namespace Tests\Feature\Admin;

use App\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SeoIndexTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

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

        DB::table('seo')->delete();
        $now = now();
        $rows = [
            ['route_name' => 'page.home', 'title' => 'DriveIt — сообщество автомобилистов', 'description' => 'Бортжурналы, маршруты и советы водителей.'],
            ['route_name' => 'logs.index', 'title' => 'Бортжурналы владельцев авто — DriveIt', 'description' => 'Ремонт, обслуживание и опыт владельцев.'],
            ['route_name' => 'routes.index', 'title' => 'Маршруты для автопутешествий — DriveIt', 'description' => ''],
            ['route_name' => 'posts.index', 'title' => 'Публикации — DriveIt', 'description' => 'Новости и истории из жизни сообщества.'],
            ['route_name' => 'articles.index', 'title' => 'Публикации — DriveIt', 'description' => 'Обзоры, тесты и советы автомобилистам.'],
            ['route_name' => 'search.index', 'title' => 'Поиск по сайту — DriveIt', 'description' => 'Результаты поиска по сайту DriveIt.'],
        ];
        foreach ($rows as $row) {
            DB::table('seo')->insert($row + ['created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function test_seo_index_renders_heading_actions_tabs_and_filters(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.seo'));

        $response->assertOk()
            ->assertSee('SEO')
            ->assertSee('Проверить сайт')
            ->assertSee('Создать SEO-запись')
            ->assertSee(route('seo.create'), false)
            ->assertSee('Страницы')
            ->assertSee('Шаблоны')
            ->assertSee('Редиректы')
            ->assertSee('Карта сайта')
            ->assertSee('robots.txt')
            ->assertSee('Поиск по названию или URL')
            ->assertSee('Все типы страниц')
            ->assertSee('Индексация')
            ->assertSee('С ошибками')
            ->assertSee('admin-tabs__item is-disabled', false)
            ->assertSee('admin-tabs__item is-active', false)
            ->assertSee('href="' . route('admin.seo') . '"', false)
            ->assertSee('admin-seo-errors-count', false);

        $html = $response->getContent();

        // Вкладка «Страницы» активна и содержит счётчик реальных записей.
        $xpath = $this->xpath($html);
        $activeTab = $xpath->query("//nav[contains(@class,'admin-tabs')]//a[contains(@class,'is-active')]")->item(0);
        $this->assertNotNull($activeTab);
        $this->assertSame('Страницы', trim($xpath->query('.//text()[not(ancestor::span)]', $activeTab)->item(0)->nodeValue));
        $this->assertSame('6', trim($xpath->query(".//span[contains(@class,'admin-tabs__count')]", $activeTab)->item(0)->textContent));

        // Кнопка «С ошибками» считает пустые описания и дубли Title.
        $errorCount = $xpath->query("//*[contains(@class,'admin-seo-errors-count')]")->item(0);
        $this->assertNotNull($errorCount);
        $this->assertSame('3', trim($errorCount->textContent));

        // Реальная таблица с thead/th.
        $this->assertSame(6, $xpath->query("//table[contains(@class,'admin-seo-table')]//thead//th")->length);
        foreach (['Страница', 'Title и Description', 'Индексация', 'Метатеги'] as $heading) {
            $this->assertGreaterThan(0, $xpath->query("//table[contains(@class,'admin-seo-table')]//thead//th[contains(normalize-space(.), '$heading')]")->length);
        }
        $this->assertSame(6, $xpath->query("//table[contains(@class,'admin-seo-table')]//tbody/tr")->length);

        $response->assertSee('1–6 из 6')
            ->assertSee('images/admin/seo-1.jpg', false)
            ->assertSee('admin-seo-thumb--empty', false);
    }

    public function test_seo_index_renders_rows_from_database_with_badges_and_indexation(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.seo'));
        $response->assertOk();

        $html = $response->getContent();
        $xpath = $this->xpath($html);

        $rows = $this->rowsByPath($xpath);
        $this->assertArrayHasKey('/', $rows);
        $this->assertArrayHasKey('/logs', $rows);
        $this->assertArrayHasKey('/routes', $rows);
        $this->assertArrayHasKey('/posts', $rows);
        $this->assertArrayHasKey('/articles', $rows);
        $this->assertArrayHasKey('/search', $rows);

        $this->assertStringContainsString('Главная', $rows['/']['text']);
        $this->assertStringContainsString('Бортжурналы', $rows['/logs']['text']);
        $this->assertStringContainsString('Маршруты', $rows['/routes']['text']);
        $this->assertStringContainsString('Статьи', $rows['/articles']['text']);
        $this->assertStringContainsString('Поиск', $rows['/search']['text']);

        $this->assertStringContainsString('DriveIt — сообщество автомобилистов', $rows['/']['text']);
        $this->assertStringContainsString('Бортжурналы, маршруты и советы водителей.', $rows['/']['text']);

        $this->assertStringContainsString('Описание не задано', $rows['/routes']['text']);
        $this->assertStringContainsString('Нет описания', $rows['/routes']['text']);
        $this->assertStringContainsString('Дубль Title', $rows['/posts']['text']);
        $this->assertStringContainsString('Дубль Title', $rows['/articles']['text']);

        $this->assertStringContainsString('Заполнены', $rows['/']['text']);
        $this->assertStringContainsString('Разрешена', $rows['/']['text']);
        $this->assertStringContainsString('Запрещена', $rows['/search']['text']);
        $this->assertStringContainsString('Заполнены', $rows['/search']['text']);

        // Бейджи: 1 «Нет описания», 2 «Дубль Title», 3 «Заполнены».
        $this->assertSame(1, $xpath->query("//span[contains(@class,'admin-badge--warning')]")->length);
        $this->assertSame(2, $xpath->query("//span[contains(@class,'admin-badge--danger')]")->length);
        $this->assertSame(3, $xpath->query("//span[contains(@class,'admin-badge--success')]")->length);

        // Индексация: 5 разрешена, 1 запрещена.
        $this->assertSame(1, $xpath->query("//span[contains(@class,'admin-seo-index--off')]")->length);
        $this->assertSame(5, $xpath->query("//span[contains(@class,'admin-seo-index--on')]")->length);

        // Действия: карандаш ведёт на редактирование, меню — на просмотр.
        $homeId = DB::table('seo')->where('route_name', 'page.home')->value('id');
        $response->assertSee(route('seo.edit', $homeId), false)
            ->assertSee(route('seo.show', $homeId), false);
    }

    public function test_seo_index_forbids_indexation_for_search_and_admin_routes(): void
    {
        DB::table('seo')->insert([
            'route_name' => 'admin.seo',
            'title' => 'SEO',
            'description' => 'Управление SEO',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.seo'))->assertOk();
        $xpath = $this->xpath($response->getContent());
        $rows = $this->rowsByPath($xpath);
        $this->assertStringContainsString('Запрещена', $rows['/search']['text']);
        $this->assertSame(1, $xpath->query("//span[contains(@class,'admin-seo-index--off')]")->length);

        // Седьмая запись уходит на вторую страницу (по 6 строк на страницу).
        $page2 = $this->get(route('admin.seo', ['page' => 2]))->assertOk();
        $xpath2 = $this->xpath($page2->getContent());
        $rows2 = $this->rowsByPath($xpath2);
        $this->assertArrayHasKey('/admin/seo', $rows2);
        $this->assertStringContainsString('SEO', $rows2['/admin/seo']['text']);
        $this->assertStringContainsString('Запрещена', $rows2['/admin/seo']['text']);
        $this->assertSame(1, $xpath2->query("//span[contains(@class,'admin-seo-index--off')]")->length);
    }

    public function test_seo_index_falls_back_for_unknown_route_names(): void
    {
        DB::table('seo')->insert([
            'route_name' => 'custom.unknown',
            'title' => 'Служебная страница',
            'description' => 'Описание служебной страницы',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->admin)->get(route('admin.seo'))
            ->assertOk()
            ->assertSee('1–6 из 7');

        $this->get(route('admin.seo', ['page' => 2]))
            ->assertOk()
            ->assertSee('custom.unknown')
            ->assertSee('Служебная страница')
            ->assertSee('Описание служебной страницы')
            ->assertSee('7–7 из 7');
    }

    public function test_seo_search_type_indexation_and_errors_filters(): void
    {
        $this->actingAs($this->admin)->get(route('admin.seo', ['q' => 'Бортжурналы']))
            ->assertOk()
            ->assertSee('Бортжурналы владельцев авто — DriveIt')
            ->assertDontSee('Поиск по сайту — DriveIt')
            ->assertSee('1–1 из 1');

        $this->get(route('admin.seo', ['q' => '/search']))
            ->assertOk()
            ->assertSee('Поиск по сайту — DriveIt')
            ->assertDontSee('Бортжурналы владельцев авто — DriveIt');

        $this->get(route('admin.seo', ['type' => 'home']))
            ->assertOk()
            ->assertSee('DriveIt — сообщество автомобилистов')
            ->assertDontSee('Поиск по сайту — DriveIt')
            ->assertSee('1–1 из 1');

        $this->get(route('admin.seo', ['type' => 'content']))
            ->assertOk()
            ->assertSee('1–4 из 4')
            ->assertDontSee('Поиск по сайту — DriveIt');

        $this->get(route('admin.seo', ['type' => 'service']))
            ->assertOk()
            ->assertSee('Поиск по сайту — DriveIt')
            ->assertDontSee('Бортжурналы владельцев авто — DriveIt')
            ->assertSee('1–1 из 1');

        $this->get(route('admin.seo', ['indexation' => 'denied']))
            ->assertOk()
            ->assertSee('Поиск по сайту — DriveIt')
            ->assertSee('1–1 из 1');

        $this->get(route('admin.seo', ['indexation' => 'allowed']))
            ->assertOk()
            ->assertSee('1–5 из 5')
            ->assertDontSee('Поиск по сайту — DriveIt');

        $this->get(route('admin.seo', ['errors' => 1]))
            ->assertOk()
            ->assertSee('1–3 из 3')
            ->assertSee('Маршруты для автопутешествий — DriveIt')
            ->assertSee('Публикации — DriveIt');

        $this->get(route('admin.seo', ['q' => 'Публикации', 'errors' => 1]))
            ->assertOk()
            ->assertSee('1–2 из 2')
            ->assertDontSee('Бортжурналы владельцев авто — DriveIt');

        $response = $this->get(route('admin.seo', ['q' => 'Публикации', 'type' => 'content']));
        $response->assertOk()
            ->assertSee('name="q"', false)
            ->assertSee('name="type"', false)
            ->assertSee('name="indexation"', false)
            ->assertViewHas('pageUrlPattern', fn (string $pattern): bool => str_contains($pattern, 'q=' . rawurlencode('Публикации'))
                && str_contains($pattern, 'type=content')
                && str_contains($pattern, 'page={page}'));
    }

    public function test_seo_flags_missing_title_as_error(): void
    {
        DB::table('seo')->insert([
            'route_name' => 'page.about',
            'title' => '',
            'description' => 'Описание страницы о сайте',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.seo', ['q' => 'О сайте']));
        $response->assertOk()
            ->assertSee('Нет Title')
            ->assertSee('1–1 из 1');
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        return new DOMXPath($document);
    }

    /**
     * @return array<string, array{text: string, node: \DOMNode}>
     */
    private function rowsByPath(DOMXPath $xpath): array
    {
        $result = [];
        foreach ($xpath->query("//table[contains(@class,'admin-seo-table')]//tbody/tr") as $row) {
            $meta = $xpath->query(".//*[contains(@class,'admin-cell-meta')]", $row)->item(0);
            if ($meta === null) {
                continue;
            }
            $result[trim($meta->textContent)] = [
                'text' => preg_replace('/\s+/u', ' ', trim($row->textContent)),
                'node' => $row,
            ];
        }

        return $result;
    }
}