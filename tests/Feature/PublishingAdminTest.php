<?php

namespace Tests\Feature;

use App\Draft;
use App\News;
use App\Post;
use App\Seo;
use App\Services\PostDashboardService;
use App\Services\PostService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PublishingAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_drafts_allow_missing_fields_and_are_visible_only_to_the_owner(): void
    {
        $owner = $this->user('owner');
        $visitor = $this->user('visitor');
        $list = route('draft.index', $owner->username);
        $create = route('draft.store', $owner->username);

        $this->postJson($create, ['slug' => 'garage'])->assertUnauthorized();
        $this->actingAs($owner)->post($create, ['slug' => 'garage', 'image' => '/garage.jpg'])
            ->assertRedirect($list);
        $draft = Draft::sole();
        $this->assertSame('/garage.jpg', $draft->image_path);
        $this->assertNull($draft->title);
        $this->assertSame($owner->id, $draft->user_id);

        $detail = route('draft.show', [$owner->username, $draft->id]);
        $this->get($list)->assertOk()->assertSee($detail);
        $this->get($detail)->assertOk()->assertSee('garage');
        $this->postJson($create, ['slug' => 'garage'])->assertUnprocessable()->assertJsonValidationErrors('slug');

        $this->actingAs($visitor)->get($list)->assertForbidden();
        $this->postJson($create, ['slug' => 'foreign'])->assertForbidden();
        $this->get(route('draft.index', $visitor->username))->assertOk()->assertDontSee($detail);
        $this->get(route('draft.show', [$visitor->username, $draft->id]))->assertNotFound();
    }

    public function test_news_crud_and_publication_are_connected_to_admin_and_public_routes(): void
    {
        $admin = $this->user('admin', true);
        $visitor = $this->user('visitor');
        $data = ['title' => 'Road update', 'description' => 'Summary', 'body' => "First line\nSecond line"];

        $this->actingAs($visitor)->postJson(route('news.store'), $data)->assertForbidden();
        $this->actingAs($admin)->postJson(route('news.store'), $data)->assertCreated();
        $news = News::sole();
        $this->assertFalse($news->isPublished());
        $this->get(route('news.index'))->assertOk()->assertDontSee('Road update');
        $this->get(route('admin.news.index'))->assertOk()->assertSee(route('news.edit', $news));
        $this->get(route('news.edit', $news))->assertOk()->assertSee('Road update');

        $this->patchJson(route('news.toggle', $news->id))->assertOk()->assertJsonPath('success', true);
        $this->assertTrue($news->refresh()->isPublished());
        $this->get(route('news.index'))->assertSee('Road update')->assertSee('Second line');
        $this->patch(route('news.toggle', $news->id))->assertRedirect(route('admin.news.index'));
        $this->assertFalse($news->refresh()->isPublished());
        $this->get(route('news.index'))->assertDontSee('Road update');
        $this->putJson(route('news.update', 'bad-id'), $data)->assertStatus(405);

        $this->put(route('news.update', $news->id), array_replace($data, [
            'title' => 'New road update', 'is_published' => true, 'date_published' => now()->addDay()->toDateTimeString(),
        ]))->assertRedirect(route('admin.news.index'));
        $this->assertSame('New road update', $news->refresh()->name);
        $this->get(route('news.index'))->assertDontSee('New road update');
        $this->travel(2)->days();
        $this->get(route('news.index'))->assertSee('New road update');

        $this->deleteJson(route('news.delete', $news->id))->assertOk()->assertJsonPath('success', true);
        $this->assertSoftDeleted($news);
        $this->get(route('news.index'))->assertDontSee('New road update');
        $this->putJson(route('news.update', $news->id), $data)->assertNotFound();
    }

    public function test_admin_can_edit_only_the_html_body_of_a_post(): void
    {
        $admin = $this->user('admin', true);
        $reader = $this->user('reader');
        $post = Post::factory()->for($admin)->create(['title' => 'Original title', 'body' => 'Old body']);
        $url = route('admin.posts.html.update', $post->id);

        $this->actingAs($reader)->putJson($url, ['body' => '<p>New body</p>'])->assertForbidden();
        $this->actingAs($admin)->putJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->put($url, ['body' => '<p>New body</p><script>alert(1)</script>'])
            ->assertRedirect(route('admin.posts.show', $post->id));

        $this->assertSame('Original title', $post->refresh()->title);
        $this->assertStringContainsString('<p>New body</p>', $post->body);
        $this->assertStringNotContainsString('<script>', $post->body);
    }

    public function test_dashboard_ignores_non_public_posts_and_views_do_not_reset_dashboard_cache(): void
    {
        (new \SeoTableSeeder())->run();
        $admin = $this->user('admin', true);
        $publishedAt = now()->subMonth()->startOfMonth();
        $published = Post::factory()->for($admin)->create(['date_published' => $publishedAt, 'views' => 10]);
        foreach ([
            ['date_published' => null],
            ['date_published' => $publishedAt, 'archived_at' => now()],
            ['date_published' => $publishedAt, 'is_published' => false],
            ['date_published' => now()->addDay()],
        ] as $data) {
            Post::factory()->for($admin)->create($data);
        }

        $dashboard = route('admin.index');
        $expected = [['year' => $publishedAt->year, 'month' => $publishedAt->month, 'count' => 1]];
        $this->actingAs($admin)->get($dashboard)->assertOk()
            ->assertViewHas('posts', fn ($posts) => $posts->all() === $expected);
        $updatedAt = $published->getRawOriginal('updated_at');
        $this->travel(1)->second();
        app(PostService::class)->incrementViews($published->id);
        $this->assertSame(11, $published->refresh()->views);
        $this->assertSame($updatedAt, $published->getRawOriginal('updated_at'));
        $this->assertTrue(Cache::has('posts_dashboard_stats:v2'));

        app(PostService::class)->archive($published->id);
        $this->assertSame([], app(PostDashboardService::class)->getPostDashboard()->all());
    }

    public function test_seo_updates_and_deletion_invalidate_a_warmed_route_and_missing_items_return_404(): void
    {
        (new \SeoTableSeeder())->run();
        $admin = $this->user('admin', true);
        $seo = Seo::where('route_name', 'page.home')->sole();
        $this->get('/')->assertOk()->assertSee($seo->title);

        $this->actingAs($admin)->get(route('seo.show', 999999))->assertNotFound();
        $this->put(route('seo.update', $seo->id), ['title' => 'New home title', 'description' => 'New description'])
            ->assertRedirect(route('seo.show', $seo->id));
        $this->get('/')->assertOk()->assertSee('New home title');

        $this->delete(route('seo.destroy', $seo->id))->assertRedirect(route('admin.seo'));
        $this->assertFalse(Cache::has('seo:page.home'));
        $this->get(route('seo.show', $seo->id))->assertNotFound();
        $adminSeo = Seo::factory()->create(['route_name' => 'admin.seo']);
        $this->delete(route('seo.destroy', $adminSeo->id))->assertRedirect(route('admin.seo'));
        $this->get(route('admin.seo'))->assertOk();
    }

    private function user(string $username, bool $admin = false): User
    {
        $user = User::factory()->create(['username' => $username, 'email_verified_at' => now()]);
        DB::table('profiles')->insert(['user_id' => $user->id, 'avatar' => '/avatar.png', 'public' => true]);
        if ($admin) {
            $user->assignRole(Role::findOrCreate('admin', 'web'));
        }

        return $user;
    }
}
