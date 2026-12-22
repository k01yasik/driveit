<?php

namespace Tests\Feature\Admin;

use App\Category;
use App\Post;
use App\PostRoute;
use App\Redirect;
use App\RobotsHistory;
use App\SeoTemplate;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SeoStage6Test extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private string $originalRobots;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-22 12:00:00');
        (new \SeoTableSeeder())->run();
        $this->originalRobots = is_file(public_path('robots.txt')) ? (string) file_get_contents(public_path('robots.txt')) : '';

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

    protected function tearDown(): void
    {
        if ($this->originalRobots !== '') {
            @file_put_contents(public_path('robots.txt'), $this->originalRobots);
        }
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_statistics_csv_export_contains_report_sections(): void
    {
        $category = Category::where('name', 'articles')->firstOrFail();
        $post = Post::factory()->for($this->admin)->create([
            'name' => 'Популярная статья для экспорта',
            'title' => 'Популярная статья для экспорта',
            'slug' => 'export-post',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-18 12:00:00'),
            'views' => 4321,
        ]);
        $post->categories()->attach($category);
        DB::table('post_views_daily')->insert([
            'post_id' => $post->id,
            'view_date' => now()->toDateString(),
            'views' => 4321,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->admin)->get(route('admin.statistics', ['period' => 7]))
            ->assertOk()
            ->assertSee(route('admin.statistics.export', ['period' => 7]), false)
            ->assertSee('Сеансы');

        $response = $this->actingAs($this->admin)->get(route('admin.statistics.export', ['period' => 7]));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('statistics-', (string) $response->headers->get('Content-Disposition'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Показатель;Значение;Изменение', $csv);
        $this->assertStringContainsString('Посетители', $csv);
        $this->assertStringContainsString('Просмотры', $csv);
        $this->assertStringContainsString('Сеансы', $csv);
        $this->assertStringContainsString('Новые участники', $csv);
        $this->assertStringContainsString('Среднее время', $csv);
        $this->assertStringContainsString('Популярные публикации', $csv);
        $this->assertStringContainsString('Популярная статья для экспорта', $csv);
        $this->assertStringContainsString('Источник трафика', $csv);
        $this->assertStringContainsString('Устройство', $csv);

        $reader = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($reader)->get(route('admin.statistics.export'))->assertForbidden();
    }

    public function test_seo_tabs_are_enabled_and_check_finds_errors(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.seo'));
        $response->assertOk()
            ->assertSee(route('admin.seo.templates'), false)
            ->assertSee(route('admin.seo.redirects'), false)
            ->assertSee(route('admin.seo.sitemap'), false)
            ->assertSee(route('admin.seo.robots'), false)
            ->assertSee(route('admin.seo.check'), false)
            ->assertDontSee('admin-tabs__item is-disabled', false);

        DB::table('seo')->insert([
            ['route_name' => 'no.route.exists', 'title' => '', 'description' => '', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $category = Category::where('name', 'articles')->firstOrFail();
        $post = Post::factory()->for($this->admin)->create([
            'name' => 'Запись без описания',
            'title' => 'Запись без описания',
            'slug' => 'no-meta-post',
            'description' => '',
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);
        $post->categories()->attach($category);

        $check = $this->actingAs($this->admin)->post(route('admin.seo.check'));
        $check->assertRedirect(route('admin.seo'))
            ->assertSessionHas('admin_status')
            ->assertSessionHas('seo_check', function (array $result): bool {
                $items = implode("\n", $result['items']);

                return $result['errors'] > 0
                    && $result['checked'] >= 6
                    && str_contains($items, 'Нет Title: no.route.exists')
                    && str_contains($items, 'Нет описания: no.route.exists')
                    && str_contains($items, 'Нет маршрута: no.route.exists')
                    && str_contains($items, 'Публикация без метаданных: Запись без описания');
            });

        $this->actingAs($this->admin)->get(route('admin.seo'))
            ->assertOk()
            ->assertSee('Результаты проверки')
            ->assertSee('Нет Title: no.route.exists');
    }

    public function test_seo_templates_update_and_apply_to_public_pages(): void
    {
        $category = Category::where('name', 'articles')->firstOrFail();
        $post = Post::factory()->for($this->admin)->create([
            'name' => 'Запись для шаблона',
            'title' => 'Исходный Title',
            'description' => 'Исходное описание',
            'slug' => 'template-post',
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);
        $post->categories()->attach($category);

        $this->actingAs($this->admin)->get(route('admin.seo.templates'))
            ->assertOk()
            ->assertSee('Публикации')
            ->assertSee('Бортжурналы')
            ->assertSee('Маршруты')
            ->assertSee('Категории')
            ->assertSee('Профили пользователей')
            ->assertSee('Страницы пагинации')
            ->assertSee('name="title_template[post]"', false)
            ->assertSee('name="description_template[route]"', false)
            ->assertSee('Предпросмотр');

        $payload = [
            'title_template' => [
                'post' => '{post_title} — {category_name} | {site_name}',
                'journal' => '{post_title}',
                'route' => '{post_name} — маршрут {region} | {site_name}',
                'category' => '{category_display} — {site_name}',
                'profile' => '{username} — профиль | {site_name}',
                'pagination' => '{base_title}{page_suffix}',
            ],
            'description_template' => [
                'post' => '{post_description}',
                'journal' => '{post_description}',
                'route' => '{post_description}',
                'category' => 'Все записи раздела «{category_display}» на {site_name}.{page_sentence}',
                'profile' => '{base_description}',
                'pagination' => '{base_description}{page_sentence}',
            ],
        ];

        $this->post(route('admin.seo.templates.update'), $payload)
            ->assertRedirect(route('admin.seo.templates'))
            ->assertSessionHasNoErrors();

        $this->assertSame('{post_title} — {category_name} | {site_name}', SeoTemplate::where('type', 'post')->value('title_template'));

        $this->get(route('posts.show', 'template-post'))
            ->assertOk()
            ->assertSee('Исходный Title —', false)
            ->assertSee('| DriveIt', false);

        $this->get(route('category.show', ['category' => 'articles']))
            ->assertOk()
            ->assertSee('Статьи — DriveIt');

        $this->get(route('user.profile', ['username' => 'm.orlov']))
            ->assertOk()
            ->assertSee('m.orlov — профиль | DriveIt');

        $this->post(route('admin.seo.templates.update'), array_replace_recursive($payload, [
            'title_template' => ['post' => '{unknown_placeholder}'],
        ]))->assertSessionHasErrors('title_template.post');
    }

    public function test_redirects_crud_cycle_toggle_and_auto_slug_redirect(): void
    {
        $this->actingAs($this->admin)->get(route('admin.seo.redirects'))
            ->assertOk()
            ->assertSee('Редиректы')
            ->assertSee('Добавить редирект')
            ->assertSee('name="from_path"', false)
            ->assertSee('name="to_path"', false)
            ->assertSee('name="status_code"', false);

        $this->post(route('admin.seo.redirects.store'), [
            'from_path' => 'old-page/',
            'to_path' => '/posts/new-page',
            'status_code' => 301,
            'is_active' => '1',
        ])->assertRedirect(route('admin.seo.redirects'))->assertSessionHasNoErrors();

        $redirect = Redirect::where('from_path', '/old-page')->firstOrFail();
        $this->assertSame('/posts/new-page', $redirect->to_path);
        $this->assertSame(301, $redirect->status_code);

        $this->get('/old-page')->assertStatus(301)->assertRedirect(url('/posts/new-page'));
        $this->assertSame(1, $redirect->fresh()->hits);

        $this->actingAs($this->admin)->post(route('admin.seo.redirects.toggle', ['id' => $redirect->id]))->assertRedirect();
        $this->assertFalse($redirect->fresh()->is_active);
        $this->get('/old-page')->assertNotFound();

        $this->post(route('admin.seo.redirects.toggle', ['id' => $redirect->id]))->assertRedirect();
        $this->get('/old-page')->assertStatus(301);

        // Цикл и дубли отклоняются.
        $this->post(route('admin.seo.redirects.store'), [
            'from_path' => '/posts/new-page',
            'to_path' => '/old-page',
            'status_code' => 302,
        ])->assertSessionHasErrors('to_path');

        $this->post(route('admin.seo.redirects.store'), [
            'from_path' => '/old-page',
            'to_path' => '/other-page',
            'status_code' => 301,
        ])->assertSessionHasErrors('from_path');

        $this->post(route('admin.seo.redirects.store'), [
            'from_path' => '/same',
            'to_path' => '/same',
            'status_code' => 301,
        ])->assertSessionHasErrors('to_path');

        $this->actingAs($this->admin)->delete(route('admin.seo.redirects.destroy', ['id' => $redirect->id]))->assertRedirect();
        $this->assertDatabaseCount('redirects', 0);

        // Смена slug публикации создаёт 301-редирект со старого адреса.
        $post = Post::factory()->for($this->admin)->create([
            'name' => 'Запись со сменой слага',
            'title' => 'Запись со сменой слага',
            'slug' => 'old-slug',
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);
        $post->forceFill(['slug' => 'new-slug'])->save();

        $this->assertDatabaseHas('redirects', [
            'from_path' => '/posts/old-slug',
            'to_path' => '/posts/new-slug',
            'status_code' => 301,
        ]);
        $this->get('/posts/old-slug')->assertStatus(301)->assertRedirect(url('/posts/new-slug'));
    }

    public function test_sitemap_management_and_toggles(): void
    {
        $category = Category::where('name', 'articles')->firstOrFail();
        $post = Post::factory()->for($this->admin)->create([
            'name' => 'Запись для карты сайта',
            'title' => 'Запись для карты сайта',
            'slug' => 'sitemap-post',
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);
        $post->categories()->attach($category);

        $this->actingAs($this->admin)->get(route('admin.seo.sitemap'))
            ->assertOk()
            ->assertSee('Карта сайта')
            ->assertSee(url('sitemap.xml'), false)
            ->assertSee('name="seo_sitemap_posts"', false)
            ->assertSee('name="seo_sitemap_categories"', false)
            ->assertSee('name="seo_sitemap_static"', false)
            ->assertSee('Проверить доступность');

        $this->post(route('admin.seo.sitemap.check'))->assertRedirect()->assertSessionHas('admin_status');

        $this->post(route('admin.seo.sitemap.update'), [
            'seo_sitemap_static' => '1',
        ])->assertRedirect();

        $xml = $this->get('http://localhost/sitemap.xml')->assertOk()->getContent();
        $this->assertStringNotContainsString('/category/auto', $xml);
        $this->assertStringNotContainsString('/posts/sitemap-post', $xml);
        $this->assertStringContainsString('/about', $xml);

        $this->post(route('admin.seo.sitemap.update'), [
            'seo_sitemap_posts' => '1',
            'seo_sitemap_categories' => '1',
            'seo_sitemap_static' => '1',
        ])->assertRedirect();

        $xml = $this->get('http://localhost/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('/posts/sitemap-post', $xml);
        $this->assertStringContainsString('/category/articles', $xml);
    }

    public function test_robots_editor_validation_history_and_restore(): void
    {
        $this->actingAs($this->admin)->get(route('admin.seo.robots'))
            ->assertOk()
            ->assertSee('robots.txt')
            ->assertSee('name="content"', false)
            ->assertSee('История изменений');

        $first = "User-agent: *\nDisallow: /admin\nSitemap: https://driveit.site/sitemap.xml";
        $this->post(route('admin.seo.robots.update'), ['content' => $first])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('admin_status');

        $this->assertSame($first, file_get_contents(public_path('robots.txt')));
        $this->assertSame(1, RobotsHistory::count());
        $firstHistoryId = RobotsHistory::value('id');

        $this->post(route('admin.seo.robots.update'), ['content' => "User-agent: *\n<script>alert(1)</script>"])
            ->assertSessionHasErrors('content');
        $this->assertSame($first, file_get_contents(public_path('robots.txt')));

        $second = "User-agent: *\nDisallow: /private\nSitemap: https://driveit.site/sitemap.xml";
        $this->post(route('admin.seo.robots.update'), ['content' => $second])
            ->assertSessionHasNoErrors();
        $this->assertSame($second, file_get_contents(public_path('robots.txt')));
        $this->assertSame(2, RobotsHistory::count());

        $this->post(route('admin.seo.robots.restore', ['id' => $firstHistoryId]))
            ->assertRedirect()
            ->assertSessionHas('admin_status');
        $this->assertSame($first, file_get_contents(public_path('robots.txt')));
        $this->assertSame(3, RobotsHistory::count());

        $this->actingAs($this->admin)->get(route('admin.seo.robots'))
            ->assertOk()
            ->assertSee('Восстановить');
    }
}
