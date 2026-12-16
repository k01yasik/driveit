<?php

namespace Tests\Feature;

use App\Post;
use App\Services\PostViewCounter;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Просмотры статей: один раз в сутки на посетителя, без ботов, превью,
 * автора и администратора; в карточке профиля — только опубликованные статьи.
 */
class PostViewCounterTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';

    public function test_guest_visit_counts_once_per_day(): void
    {
        $post = Post::factory()->create(['views' => 0]);

        $this->get(route('posts.show', $post->slug), ['User-Agent' => self::BROWSER])
            ->assertOk()
            ->assertCookie(PostViewCounter::COOKIE);
        $this->assertSame(1, $post->fresh()->views);

        $this->get(route('posts.show', $post->slug), ['User-Agent' => self::BROWSER])->assertOk();
        $this->get(route('posts.show', $post->slug), ['User-Agent' => self::BROWSER])->assertOk();
        $this->assertSame(1, $post->fresh()->views);
    }

    public function test_different_visitors_count_separately(): void
    {
        $post = Post::factory()->create(['views' => 0]);

        $this->get(route('posts.show', $post->slug), ['User-Agent' => self::BROWSER])->assertOk();
        $this->get(route('posts.show', $post->slug), ['User-Agent' => self::BROWSER . ' Firefox/131.0'])->assertOk();

        $this->assertSame(2, $post->fresh()->views);
    }

    public function test_visit_counts_again_after_a_day(): void
    {
        $post = Post::factory()->create(['views' => 0]);

        $this->get(route('posts.show', $post->slug), ['User-Agent' => self::BROWSER])->assertOk();
        $this->assertSame(1, $post->fresh()->views);

        $this->travel(25)->hours();
        $this->get(route('posts.show', $post->slug), ['User-Agent' => self::BROWSER])->assertOk();

        $this->assertSame(2, $post->fresh()->views);
    }

    public function test_bots_do_not_count(): void
    {
        $post = Post::factory()->create(['views' => 0]);

        foreach ([
            'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
            'Mozilla/5.0 (compatible; YandexBot/3.0; +http://yandex.com/bots)',
            'curl/8.5.0',
            '',
        ] as $agent) {
            $this->get(route('posts.show', $post->slug), ['User-Agent' => $agent])->assertOk();
        }

        $this->assertSame(0, $post->fresh()->views);
    }

    public function test_prefetch_prerender_and_head_do_not_count(): void
    {
        $post = Post::factory()->create(['views' => 0]);
        $url = route('posts.show', $post->slug);

        $this->get($url, ['User-Agent' => self::BROWSER, 'Sec-Purpose' => 'prefetch'])->assertOk();
        $this->get($url, ['User-Agent' => self::BROWSER, 'Purpose' => 'prefetch'])->assertOk();
        $this->get($url, ['User-Agent' => self::BROWSER, 'X-Moz' => 'prefetch'])->assertOk();
        $this->call('HEAD', $url, [], [], [], ['HTTP_USER_AGENT' => self::BROWSER])->assertOk();

        $this->assertSame(0, $post->fresh()->views);
    }

    public function test_author_and_admin_visits_do_not_count(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->for($author)->create(['views' => 0]);
        $url = route('posts.show', $post->slug);

        $this->actingAs($author)->get($url, ['User-Agent' => self::BROWSER])->assertOk();
        $this->assertSame(0, $post->fresh()->views);

        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin)->get($url, ['User-Agent' => self::BROWSER . ' Admin'])->assertOk();
        $this->assertSame(0, $post->fresh()->views);

        $reader = User::factory()->create();
        $this->actingAs($reader)->get($url, ['User-Agent' => self::BROWSER . ' Reader'])->assertOk();
        $this->assertSame(1, $post->fresh()->views);
    }

    public function test_profile_card_views_sum_only_published_posts(): void
    {
        (new \SeoTableSeeder())->run();
        $owner = User::factory()->create();

        Post::factory()->for($owner)->create(['is_published' => true, 'views' => 10]);
        Post::factory()->for($owner)->create(['is_published' => false, 'views' => 7]);
        Post::factory()->for($owner)->create(['is_published' => true, 'archived_at' => now(), 'views' => 5]);
        DB::table('posts')->where('user_id', '!=', $owner->id)->update(['views' => 0]);

        $this->actingAs($owner)
            ->get(route('page.home'))
            ->assertOk()
            ->assertViewHas('profileCard', fn (array $card): bool => $card['views'] === 10 && $card['posts'] === 1);
    }
}
