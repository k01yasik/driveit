<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminShellTest extends TestCase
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

    public function test_admin_layout_renders_header_sidebar_and_logo(): void
    {
        $this->actingAs($this->admin)->get(route('admin.index'))
            ->assertOk()
            ->assertSee('admin-header', false)
            ->assertSee('admin-sidebar', false)
            ->assertSee('images/admin/logo.png', false)
            ->assertSee('images/admin/sidebar-art.png', false)
            ->assertSee('Панель управления')
            ->assertSee('Открыть сайт')
            ->assertSee('aria-current="page"', false);
    }

    public function test_all_admin_sections_render_for_administrator(): void
    {
        $routes = [
            'admin.index', 'admin.posts', 'admin.journals', 'admin.routes', 'admin.comments',
            'admin.comments.unpublished', 'admin.comments.hidden', 'admin.comments.spam',
            'admin.users', 'admin.verified', 'admin.unverified',
            'admin.banned', 'admin.reports', 'admin.statistics', 'admin.seo',
            'admin.settings', 'admin.settings.publications', 'admin.settings.moderation',
            'admin.settings.notifications', 'admin.settings.security', 'admin.settings.integrations',
        ];

        foreach ($routes as $route) {
            $this->actingAs($this->admin)->get(route($route))->assertOk();
        }
    }

    public function test_sidebar_highlights_active_section(): void
    {
        $this->actingAs($this->admin)->get(route('admin.journals'))
            ->assertOk()
            ->assertSee('admin-nav__link is-active', false)
            ->assertSee('href="' . route('admin.journals') . '"', false);

        $this->actingAs($this->admin)->get(route('admin.settings.publications'))
            ->assertOk()
            ->assertSee('admin-nav__link is-active', false);
    }

    public function test_sidebar_reports_badge_is_not_fixed_when_there_are_no_reports(): void
    {
        $this->assertSame(0, \App\Support\AdminNav::newReports());

        $items = collect(\App\Support\AdminNav::items())->keyBy('key');
        $this->assertArrayNotHasKey('count', $items['reports']);
        $this->assertArrayNotHasKey('alert', $items['reports']);
    }

    public function test_bell_dot_is_hidden_when_the_administrator_has_no_unread_notifications(): void
    {
        $this->actingAs($this->admin)->get(route('admin.index'))
            ->assertOk()
            ->assertSee('admin-header__bell', false)
            ->assertDontSee('admin-header__bell-dot', false);
    }

    public function test_bell_dot_shows_only_while_there_are_unread_notifications(): void
    {
        $this->admin->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => \App\Notifications\PostCommentPublished::class,
            'data' => ['title' => 'Новый комментарий', 'body' => 'Текст', 'icon' => 'comment'],
            'read_at' => null,
        ]);

        $this->actingAs($this->admin)->get(route('admin.index'))
            ->assertOk()
            ->assertSee('admin-header__bell-dot', false);

        $this->admin->unreadNotifications()->update(['read_at' => now()]);

        $this->actingAs($this->admin)->get(route('admin.index'))
            ->assertOk()
            ->assertDontSee('admin-header__bell-dot', false);
    }

    public function test_non_admin_cannot_open_admin_panel(): void
    {
        $reader = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($reader)->get(route('admin.index'))->assertForbidden();
    }
}
