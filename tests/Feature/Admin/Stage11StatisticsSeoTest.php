<?php

namespace Tests\Feature\Admin;

use App\Post;
use App\Redirect;
use App\Seo;
use App\Services\GoogleAnalyticsService;
use App\Services\SettingsService;
use App\Support\AnalyticsPeriod;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Stage11StatisticsSeoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-22 12:00:00');
        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'stage11.admin',
            'email' => 'stage11@example.com',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function mockGa(): void
    {
        $this->mock(GoogleAnalyticsService::class, function ($mock): void {
            $mock->shouldReceive('getDashboardData')->andReturn([
                'datesQuery' => [], 'usersQuery' => [], 'previousUsersQuery' => [],
                'sourcesQuery' => [], 'devicesQuery' => [],
                'current' => ['users' => 10, 'views' => 50, 'sessions' => 20, 'avgDuration' => 100],
                'previous' => ['users' => 5, 'views' => 20, 'sessions' => 10, 'avgDuration' => 80],
            ]);
        });
    }

    public function test_popular_posts_are_counted_for_selected_period(): void
    {
        $this->mockGa();
        $category = \App\Category::where('name', 'articles')->firstOrFail();

        $old = Post::factory()->for($this->admin)->create(['name' => 'Старый хит', 'is_published' => true, 'date_published' => now()->subDays(40), 'views' => 9999]);
        $old->categories()->attach($category);
        $fresh = Post::factory()->for($this->admin)->create(['name' => 'Свежий хит', 'is_published' => true, 'date_published' => now()->subDays(2), 'views' => 5]);
        $fresh->categories()->attach($category);

        DB::table('post_views_daily')->insert([
            ['post_id' => $old->id, 'view_date' => now()->subDays(40)->toDateString(), 'views' => 500, 'created_at' => now(), 'updated_at' => now()],
            ['post_id' => $fresh->id, 'view_date' => now()->subDays(2)->toDateString(), 'views' => 30, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs($this->admin)->get(route('admin.statistics', ['period' => 7]))
            ->assertOk()
            ->assertViewHas('popularPosts', function (array $posts): bool {
                return count($posts) === 1 && $posts[0]['title'] === 'Свежий хит' && $posts[0]['views'] === '30';
            });
    }

    public function test_custom_date_range_is_supported(): void
    {
        $period = AnalyticsPeriod::resolve(7, Carbon::parse('2026-12-22'), '2026-11-01', '2026-11-10');
        $this->assertTrue($period['is_custom']);
        $this->assertSame('2026-11-01', $period['start']->toDateString());
        $this->assertSame('2026-11-10', $period['end']->toDateString());
        $this->assertSame(10, $period['days']);

        $this->mockGa();
        $this->actingAs($this->admin)->get(route('admin.statistics', ['from' => '2026-11-01', 'to' => '2026-11-10']))
            ->assertOk()
            ->assertViewHas('period', fn (array $p): bool => ($p['is_custom'] ?? false) === true);
    }

    public function test_seo_indexation_flags_control_meta_robots_and_sitemap(): void
    {
        $row = Seo::query()->where('route_name', 'page.about')->firstOrFail();

        $this->actingAs($this->admin)->put(route('seo.update', ['id' => $row->id]), [
            'title' => $row->title,
            'description' => $row->description,
            'is_indexable' => '0',
            'is_followable' => '1',
        ])->assertRedirect();

        $this->assertFalse((bool) $row->fresh()->is_indexable);
        $this->assertTrue((bool) $row->fresh()->is_followable);

        $this->get(route('page.about'))->assertOk()->assertSee('noindex,follow', false);
        $this->get(route('sitemap'))->assertOk()->assertDontSee('/about<', false);
    }

    public function test_sitemap_check_reports_valid_xml_and_redirect_can_be_updated(): void
    {
        $this->actingAs($this->admin)->post(route('admin.seo.sitemap.check'))
            ->assertRedirect()
            ->assertSessionHas('admin_status');

        $redirect = Redirect::query()->create([
            'from_path' => '/old-url',
            'to_path' => '/new-url',
            'status_code' => 301,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)->put(route('admin.seo.redirects.update', ['id' => $redirect->id]), [
            'from_path' => '/old-url',
            'to_path' => '/another-url',
            'status_code' => 302,
        ])->assertRedirect(route('admin.seo.redirects'));

        $redirect->refresh();
        $this->assertSame('/another-url', $redirect->to_path);
        $this->assertSame(302, (int) $redirect->status_code);
    }

    public function test_templates_preview_page_renders(): void
    {
        $this->actingAs($this->admin)->get(route('admin.seo.templates.preview'))
            ->assertOk()
            ->assertSee('Замена масла своими руками — DriveIt');
    }

    public function test_robots_command_writes_settings_content(): void
    {
        $path = public_path('robots.txt');
        $original = (string) file_get_contents($path);
        try {
            app(SettingsService::class)->setMany(['seo.robots_txt' => "User-agent: *\nAllow: /\nDisallow: /private"]);
            $this->artisan('seo:write-robots')->assertSuccessful();
            $this->assertStringContainsString('Disallow: /private', (string) file_get_contents($path));
        } finally {
            file_put_contents($path, $original);
        }
    }
}
