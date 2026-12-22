<?php

namespace Tests\Feature\Admin;

use App\Post;
use App\Rip;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UsersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $moderator;
    private User $participant;
    private User $unverified;
    private User $banned;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-20 14:30:00');

        (new \SeoTableSeeder())->run();

        $this->admin = $this->makeUser('m.orlov', 'Михаил', 'Орлов', 'orlov@example.com', true, '2024-03-12 10:00:00');
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));

        $this->moderator = $this->makeUser('a.vetrova', 'Алина', 'Ветрова', 'alina@example.com', true, '2024-04-08 10:00:00');
        $this->moderator->assignRole(Role::findOrCreate('moderator', 'web'));

        $this->participant = $this->makeUser('p.morozov', 'Павел', 'Морозов', 'pavel@example.com', true, '2025-06-15 10:00:00');
        $this->unverified = $this->makeUser('a.sokolova', 'Анна', 'Соколова', 'anna@example.com', false, '2026-12-20 08:00:00');
        $this->banned = $this->makeUser('o.volkov', 'Олег', 'Волков', 'volkov@example.com', true, '2025-11-17 10:00:00');
        Rip::create(['user_id' => $this->banned->id, 'rip_date' => '2026-12-18 12:00:00']);

        DB::table('users')->where('id', $this->participant->id)->update(['updated_at' => '2026-12-19 18:20:00']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_users_index_renders_real_users_roles_statuses_and_actions(): void
    {
        $postId = DB::table('posts')->insertGetId([
            'slug' => 'user-post', 'title' => 'Пост', 'name' => 'Пост', 'description' => '',
            'caption' => '', 'body' => '', 'image_path' => '', 'is_published' => true,
            'views' => 0, 'date_published' => now(), 'user_id' => $this->participant->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('comments')->insert([
            'post_id' => $postId, 'user_id' => $this->participant->id, 'message' => 'Комментарий',
            'is_verified' => true, 'level' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.users'));

        $response->assertOk()
            ->assertSee('admin-nav__link is-active', false)
            ->assertSee('Пользователи')
            ->assertSee('Добавить пользователя')
            ->assertSee('admin-table--detailed', false)
            ->assertSee('<table', false)
            ->assertSee('<thead', false)
            ->assertSee('Михаил Орлов')
            ->assertSee('orlov@example.com')
            ->assertSee('Алина Ветрова')
            ->assertSee('Павел Морозов')
            ->assertSee('Анна Соколова')
            ->assertSee('Олег Волков')
            ->assertSee('Администратор')
            ->assertSee('Модератор')
            ->assertSee('Участник')
            ->assertSee('Активен')
            ->assertSee('Не подтверждён')
            ->assertSee('Заблокирован')
            ->assertSee('/avatar.png', false)
            ->assertSee('admin-tabs__count', false)
            ->assertSee('Все')
            ->assertSee('Не подтвердили почту')
            ->assertSee('Заблокированные')
            ->assertSee(route('admin.users'))
            ->assertSee(route('admin.verified'))
            ->assertSee(route('admin.unverified'))
            ->assertSee(route('admin.banned'))
            ->assertSee(route('admin.user.show', $this->participant->username))
            ->assertSee('aria-label="Редактировать пользователя"', false)
            ->assertSee('Посты')
            ->assertSee('Регистрация')
            ->assertSee('Активность')
            ->assertSee('Статус')
            ->assertSee('Вчера, 18:20')
            ->assertSee('12 мар 2024');
    }

    public function test_users_tabs_filter_lists_and_highlight_own_tab(): void
    {
        $this->actingAs($this->admin)->get(route('admin.verified'))
            ->assertOk()
            ->assertSee('Михаил Орлов')
            ->assertSee('Павел Морозов')
            ->assertDontSee('Анна Соколова')
            ->assertSeeInOrder(['href="' . route('admin.verified') . '"', 'admin-tabs__item is-active'], false);

        $this->get(route('admin.unverified'))
            ->assertOk()
            ->assertSee('Анна Соколова')
            ->assertDontSee('Павел Морозов')
            ->assertSeeInOrder(['href="' . route('admin.unverified') . '"', 'admin-tabs__item is-active'], false);

        $this->get(route('admin.banned'))
            ->assertOk()
            ->assertSee('Олег Волков')
            ->assertDontSee('Павел Морозов')
            ->assertSeeInOrder(['href="' . route('admin.banned') . '"', 'admin-tabs__item is-active'], false);
    }

    public function test_verified_tab_excludes_banned_users(): void
    {
        $this->actingAs($this->admin)->get(route('admin.verified'))
            ->assertOk()
            ->assertSee('Павел Морозов')
            ->assertDontSee('Олег Волков');
    }

    public function test_activity_uses_last_seen_at_when_available(): void
    {
        DB::table('users')->where('id', $this->participant->id)->update([
            'updated_at' => '2026-12-19 10:00:00',
            'last_seen_at' => '2026-12-20 14:29:30',
        ]);

        $this->actingAs($this->admin)->get(route('admin.users'))
            ->assertOk()
            ->assertSee('В сети');
    }

    public function test_last_seen_at_is_updated_on_user_activity(): void
    {
        $this->assertNull($this->participant->fresh()->last_seen_at);

        $this->actingAs($this->participant)->get('/')->assertOk();

        $lastSeen = $this->participant->fresh()->last_seen_at;
        $this->assertNotNull($lastSeen);
        $this->assertSame('2026-12-20 14:30:00', $lastSeen->format('Y-m-d H:i:s'));
    }

    public function test_active_tab_count_excludes_banned_users_and_online_status_is_shown(): void
    {
        DB::table('users')->where('id', $this->participant->id)->update(['updated_at' => '2026-12-20 14:29:30']);

        $response = $this->actingAs($this->admin)->get(route('admin.users'))->assertOk();
        $response->assertSee('admin-activity__online', false)->assertSee('В сети');

        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $response->getContent());
        $xpath = new \DOMXPath($dom);
        $nodes = $xpath->query(
            "//a[contains(@class,'admin-tabs__item')][contains(@href,'" . route('admin.verified') . "')]//span[contains(@class,'admin-tabs__count')]"
        );
        $this->assertSame('3', trim((string) $nodes->item(0)?->textContent));
    }

    public function test_users_search_and_role_and_period_filters(): void
    {
        $this->actingAs($this->admin)->get(route('admin.users', ['q' => 'Морозов']))
            ->assertOk()
            ->assertSee('Павел Морозов')
            ->assertDontSee('Алина Ветрова')
            ->assertDontSee('Олег Волков');

        $this->get(route('admin.users', ['q' => 'alina@example.com']))
            ->assertOk()
            ->assertSee('Алина Ветрова')
            ->assertDontSee('Павел Морозов');

        $this->get(route('admin.users', ['q' => 'o.volkov']))
            ->assertOk()
            ->assertSee('Олег Волков')
            ->assertDontSee('Павел Морозов');

        $this->get(route('admin.users', ['role' => 'admin']))
            ->assertOk()
            ->assertSee('Михаил Орлов')
            ->assertDontSee('Алина Ветрова')
            ->assertDontSee('Павел Морозов');

        $this->get(route('admin.users', ['role' => 'moderator']))
            ->assertOk()
            ->assertSee('Алина Ветрова')
            ->assertDontSee('Михаил Орлов')
            ->assertDontSee('Павел Морозов');

        $this->get(route('admin.users', ['role' => 'user']))
            ->assertOk()
            ->assertSee('Павел Морозов')
            ->assertSee('Анна Соколова')
            ->assertSee('Олег Волков')
            ->assertDontSee('Михаил Орлов')
            ->assertDontSee('Алина Ветрова');

        $this->get(route('admin.users', ['period' => '7']))
            ->assertOk()
            ->assertSee('Анна Соколова')
            ->assertDontSee('Павел Морозов')
            ->assertDontSee('Олег Волков');

        $this->get(route('admin.users', ['role' => 'user', 'q' => 'Павел']))
            ->assertOk()
            ->assertSee('Павел Морозов')
            ->assertDontSee('Анна Соколова')
            ->assertDontSee('Олег Волков');
    }

    public function test_users_sorting_and_pagination_keeps_filters(): void
    {
        DB::table('users')->where('id', $this->participant->id)->update(['last_seen_at' => '2026-12-20 14:00:00']);
        DB::table('users')->where('id', $this->moderator->id)->update(['last_seen_at' => '2026-12-19 10:00:00']);
        DB::table('users')->where('id', $this->admin->id)->update(['last_seen_at' => '2026-12-18 10:00:00']);
        DB::table('users')->where('id', $this->unverified->id)->update(['last_seen_at' => null, 'updated_at' => '2026-12-20 08:00:00']);
        DB::table('users')->where('id', $this->banned->id)->update(['last_seen_at' => null, 'updated_at' => '2025-11-17 10:00:00']);

        // При запросе middleware обновляет last_seen_at администратора на «сейчас»,
        // поэтому он оказывается первым в сортировке по активности.
        $this->actingAs($this->admin)->get(route('admin.users', ['sort' => 'activity_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Михаил Орлов', 'Павел Морозов', 'Анна Соколова', 'Алина Ветрова', 'Олег Волков']);

        $this->get(route('admin.users', ['sort' => 'registered_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Анна Соколова', 'Олег Волков', 'Павел Морозов', 'Алина Ветрова', 'Михаил Орлов']);

        $response = $this->get(route('admin.users', ['q' => 'Павел', 'sort' => 'activity_desc']));
        $response->assertOk()
            ->assertViewHas('pageUrlPattern', fn (string $pattern): bool => str_contains($pattern, 'q=' . rawurlencode('Павел'))
                && str_contains($pattern, 'sort=activity_desc')
                && str_contains($pattern, 'page={page}'));
    }

    public function test_users_bulk_ban_and_unban(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.users'))
            ->post(route('admin.users.bulk'), [
                'ids' => [$this->participant->id, $this->admin->id],
                'action' => 'ban',
            ])
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('admin_status');

        $this->assertNotNull($this->participant->fresh()->rip);
        $this->assertNull($this->admin->fresh()->rip);

        $this->post(route('admin.users.bulk'), [
            'ids' => [$this->participant->id],
            'action' => 'unban',
        ])->assertRedirect();

        $this->assertNull($this->participant->fresh()->rip);

        $this->post(route('admin.users.bulk'), [
            'ids' => [],
            'action' => 'ban',
        ])->assertSessionHasErrors('ids');

        $this->post(route('admin.users.bulk'), [
            'ids' => [$this->participant->id],
            'action' => 'delete',
        ])->assertSessionHasErrors('action');
    }

    private function makeUser(string $username, string $first, string $last, string $email, bool $verified, string $createdAt): User
    {
        $id = DB::table('users')->insertGetId([
            'username' => $username,
            'email' => $email,
            'email_verified_at' => $verified ? $createdAt : null,
            'password' => bcrypt('secret'),
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
        DB::table('profiles')->insert([
            'user_id' => $id,
            'avatar' => '/avatar.png',
            'public' => true,
            'first_name' => $first,
            'last_name' => $last,
        ]);

        return User::findOrFail($id);
    }

    public function test_users_page_falls_back_to_username_and_shows_zero_counts(): void
    {
        $id = DB::table('users')->insertGetId([
            'username' => 'fallback-user',
            'email' => 'fallback@example.com',
            'email_verified_at' => now(),
            'password' => bcrypt('secret'),
            'created_at' => '2025-01-10 09:00:00',
            'updated_at' => '2025-01-11 09:30:00',
        ]);
        DB::table('profiles')->insert([
            'user_id' => $id, 'avatar' => '', 'public' => true,
            'first_name' => null, 'last_name' => null,
        ]);

        $this->actingAs($this->admin)->get(route('admin.users'))
            ->assertOk()
            ->assertSee('fallback-user')
            ->assertSee('fallback@example.com')
            ->assertSee('10 янв 2025')
            ->assertSee('11 янв 2025')
            ->assertSee('1–6 из 6');
    }
}