<?php

namespace Tests\Feature\Admin;

use App\Car;
use App\Category;
use App\Post;
use App\Services\GoogleAnalyticsService;
use App\Services\SettingsService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Stage7AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-20 15:00:00');
        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'stage7.admin',
            'email' => 'stage7@example.com',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_overview_kpi_excludes_posts_not_visible_on_site(): void
    {
        Post::factory()->for($this->admin)->create([
            'is_published' => true,
            'moderation_status' => Post::MODERATION_APPROVED,
            'date_published' => Carbon::parse('2026-12-18 10:00:00'),
        ]);
        // На проверке — в админке is_published=true, но на сайте не виден.
        Post::factory()->for($this->admin)->create([
            'is_published' => true,
            'moderation_status' => Post::MODERATION_PENDING,
            'date_published' => Carbon::parse('2026-12-18 11:00:00'),
        ]);
        // Архив.
        Post::factory()->for($this->admin)->create([
            'is_published' => true,
            'moderation_status' => Post::MODERATION_APPROVED,
            'archived_at' => now(),
            'date_published' => Carbon::parse('2026-12-18 12:00:00'),
        ]);
        // Скрытый бортжурнал.
        $car = Car::query()->create(['user_id' => $this->admin->id, 'make' => 'Lada', 'model' => 'Vesta', 'journal_status' => Car::JOURNAL_HIDDEN]);
        Post::factory()->for($this->admin)->create([
            'is_published' => true,
            'moderation_status' => Post::MODERATION_APPROVED,
            'car_id' => $car->id,
            'date_published' => Carbon::parse('2026-12-18 13:00:00'),
        ]);

        $this->mock(GoogleAnalyticsService::class, function ($mock): void {
            $mock->shouldReceive('getDashboardData')->once()->andReturn([
                'datesQuery' => [], 'usersQuery' => [], 'previousUsersQuery' => [],
                'current' => ['users' => 1, 'views' => 1, 'sessions' => 1, 'avgDuration' => 1],
                'previous' => ['users' => 1, 'views' => 1, 'sessions' => 1, 'avgDuration' => 1],
            ]);
        });

        $this->actingAs($this->admin)->get(route('admin.index'))
            ->assertOk()
            ->assertViewHas('kpi', function (array $kpi): bool {
                $item = collect($kpi)->firstWhere('label', 'Публикации');
                return $item !== null && $item['value'] === '1';
            });
    }

    public function test_overview_links_to_filtered_tabs_and_unified_moderation_page(): void
    {
        $this->mock(GoogleAnalyticsService::class, function ($mock): void {
            $mock->shouldReceive('getDashboardData')->once()->andReturn([
                'datesQuery' => [], 'usersQuery' => [], 'previousUsersQuery' => [],
                'current' => ['users' => 1, 'views' => 1, 'sessions' => 1, 'avgDuration' => 1],
                'previous' => ['users' => 1, 'views' => 1, 'sessions' => 1, 'avgDuration' => 1],
            ]);
        });

        $this->actingAs($this->admin)->get(route('admin.index'))
            ->assertOk()
            ->assertSee(route('admin.posts', ['moderation' => 'pending']), false)
            ->assertSee(route('admin.reports', ['status' => 'new']), false)
            ->assertSee(route('admin.moderation'), false);

        $this->actingAs($this->admin)->get(route('admin.moderation'))
            ->assertOk()
            ->assertSee('Модерация');
    }

    public function test_posts_tabs_have_rejected_and_revision_and_published_ignores_pending(): void
    {
        Post::factory()->for($this->admin)->create([
            'is_published' => true,
            'moderation_status' => Post::MODERATION_PENDING,
        ]);
        Post::factory()->for($this->admin)->create([
            'is_published' => true,
            'moderation_status' => Post::MODERATION_REJECTED,
        ]);
        Post::factory()->for($this->admin)->create([
            'is_published' => false,
            'moderation_status' => Post::MODERATION_REVISION,
        ]);

        $this->actingAs($this->admin)->get(route('admin.posts'))
            ->assertOk()
            ->assertViewHas('tabs', function (array $tabs): bool {
                $byLabel = collect($tabs)->keyBy('label');
                return isset($byLabel['Отклонённые'], $byLabel['На доработке'])
                    && $byLabel['Опубликовано']['count'] === 0
                    && $byLabel['Отклонённые']['count'] === 1
                    && $byLabel['На доработке']['count'] === 1;
            });
    }

    public function test_bulk_publish_approves_moderation(): void
    {
        $post = Post::factory()->for($this->admin)->create([
            'is_published' => false,
            'moderation_status' => Post::MODERATION_PENDING,
        ]);

        $this->actingAs($this->admin)->post(route('admin.posts.bulk'), [
            'ids' => [$post->id],
            'action' => 'publish',
        ])->assertRedirect();

        $post->refresh();
        $this->assertSame(Post::MODERATION_APPROVED, $post->moderation_status);
        $this->assertTrue((bool) $post->is_published);
        $this->assertTrue($post->isPublished());
    }

    public function test_copy_from_prefills_create_form(): void
    {
        $category = Category::query()->firstOrFail();
        $source = Post::factory()->for($this->admin)->create([
            'name' => 'Исходный заголовок',
            'title' => 'Исходный title',
            'description' => 'Исходное описание',
            'caption' => 'Исходная подпись',
            'body' => '<p>Исходный текст</p>',
            'slug' => 'source-post',
        ]);
        $source->categories()->sync([$category->id]);

        $this->actingAs($this->admin)->get(route('admin.posts.create', ['copy_from' => $source->id]))
            ->assertOk()
            ->assertSee('Исходный заголовок')
            ->assertSee('Исходный текст', false);
    }

    public function test_yandex_metrika_uses_setting_and_renders_nothing_when_empty(): void
    {
        $settings = app(SettingsService::class);
        $settings->setMany(['integrations.yandex_metrika_id' => '987654']);

        $request = Request::create('https://driveit.site/');
        $this->app->instance('request', $request);

        $html = Blade::render('<x-noscript.yandex-noscript />');
        $this->assertStringContainsString('987654', $html);
        $this->assertStringNotContainsString('114788977', $html);

        $settings->setMany(['integrations.yandex_metrika_id' => '']);
        $html = Blade::render('<x-noscript.yandex-noscript />');
        $this->assertStringNotContainsString('mc.yandex.ru', $html);
    }

    public function test_settings_buttons_for_stop_word_delete_and_test_mail_work(): void
    {
        Mail::fake();
        $settings = app(SettingsService::class);
        $settings->setMany(['moderation.stop_words' => ['спам', 'реклама']]);

        $this->actingAs($this->admin)->get(route('admin.settings.moderation'))
            ->assertOk()
            ->assertSee('name="stop_word"', false);

        $this->actingAs($this->admin)->post(route('admin.settings.stop-word.delete'), ['word' => 'спам'])
            ->assertRedirect();
        $this->assertSame(['реклама'], $settings->get('moderation.stop_words'));

        $this->actingAs($this->admin)->get(route('admin.settings.notifications'))
            ->assertOk()
            ->assertSee('action="' . route('admin.settings.test-mail') . '"', false);
    }

    public function test_sitemap_categories_come_from_database_and_robots_allows_crawling(): void
    {
        $this->get(route('sitemap'))->assertOk();

        $journal = Category::query()->where('name', 'journal')->first();
        if ($journal !== null) {
            $this->get(route('sitemap'))->assertSee('/category/' . $journal->name, false);
        }

        $robots = (string) file_get_contents(public_path('robots.txt'));
        $this->assertStringNotContainsString("Disallow: /\n", $robots . "\n");
        $this->assertStringContainsString('Allow: /', $robots);
        $this->assertStringContainsString('sitemap:', strtolower($robots));
    }
}
