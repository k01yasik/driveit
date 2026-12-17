<?php

namespace Tests\Feature;

use App\Entities\Post;
use App\Repositories\Interfaces\PostRepositoryInterface;
use App\Services\PostService;
use App\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PostRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_publication_commands_refresh_a_warmed_post_listing(): void
    {
        $repository = app(PostRepositoryInterface::class);
        $repository->store($this->postEntity(null, 'Original'), $this->userId(), []);
        $post = $this->postEntity((int) DB::table('posts')->value('id'), 'Original');
        $service = app(PostService::class);

        $this->assertFalse($repository->getPostStatus($post));
        $this->assertSame([], $repository->getTopPosts(3));

        $service->publish($post->getId());
        $this->assertTrue($repository->getPostStatus($post));
        $this->assertCount(1, $repository->getTopPosts(3));

        $service->unpublish($post->getId());
        $this->assertFalse($repository->getPostStatus($post));
        $this->assertSame([], $repository->getTopPosts(3));
    }

    public function test_listing_stats_are_refreshed_after_the_cache_is_warmed(): void
    {
        $repository = app(PostRepositoryInterface::class);
        $owner = User::factory()->create();
        $post = \App\Post::factory()->create([
            'user_id' => $owner->id,
            'views' => 10,
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);

        $first = $repository->getPostsForPage(1, 10);
        $this->assertSame(0, $first[0]['rating_count']);
        $this->assertSame(0, $first[0]['comments_count']);

        DB::table('posts')->where('id', $post->id)->update(['views' => 1234]);
        DB::table('ratings')->insert([
            'user_id' => $owner->id,
            'post_id' => $post->id,
            'rating' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('comments')->insert([
            'user_id' => $owner->id,
            'post_id' => $post->id,
            'message' => 'Свежий комментарий',
            'is_verified' => true,
            'level' => 0,
            'parent_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $second = $repository->getPostsForPage(1, 10);

        $this->assertSame(1234, $second[0]['views']);
        $this->assertSame(1, $second[0]['rating_count']);
        $this->assertSame(1, $second[0]['comments_count']);
    }

    public function test_category_write_failure_rolls_back_post_and_category_changes(): void
    {
        $repository = app(PostRepositoryInterface::class);
        $userId = $this->userId();
        $categoryId = DB::table('categories')->insertGetId(['name' => 'Original category', 'displayname' => 'Original category', 'has_child' => false]);
        $repository->store($this->postEntity(null, 'Original'), $userId, [$categoryId]);
        $postId = (int) DB::table('posts')->value('id');

        DB::unprepared(<<<'SQL'
            CREATE TEMP TRIGGER reject_category_insert BEFORE INSERT ON category_post
            BEGIN
                SELECT RAISE(ABORT, 'category insert failed');
            END
            SQL);

        try {
            $repository->update($this->postEntity($postId, 'Changed'), $postId, [$categoryId + 1]);
            $this->fail('Expected the category insert to fail.');
        } catch (QueryException) {
            $this->assertDatabaseHas('posts', ['id' => $postId, 'title' => 'Original']);
            $this->assertDatabaseHas('category_post', ['post_id' => $postId, 'category_id' => $categoryId]);
        }
    }

    public function test_admin_lifecycle_commands_are_idempotent_and_preserve_post_data(): void
    {
        $admin = User::findOrFail($this->userId());
        $admin->forceFill(['email_verified_at' => now()])->save();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $repository = app(PostRepositoryInterface::class);
        $repository->store($this->postEntity(null, 'Original'), $admin->id, []);
        $id = (int) DB::table('posts')->value('id');
        $repository->getPostsForSitemap();

        $this->actingAs($admin);
        $this->putJson(route('admin.posts.publish', $id))->assertNoContent();
        $publishedAt = DB::table('posts')->where('id', $id)->value('date_published');

        $this->travel(1)->minute();
        $this->putJson(route('admin.posts.publish', $id))->assertNoContent();
        $this->assertDatabaseHas('posts', ['id' => $id, 'is_published' => true, 'date_published' => $publishedAt]);
        $this->assertCount(1, $repository->getPostsForSitemap());

        $this->putJson(route('admin.posts.archive', $id))->assertNoContent();
        $archivedAt = DB::table('posts')->where('id', $id)->value('archived_at');
        $this->assertNotNull($archivedAt);
        $this->travel(1)->minute();
        $this->putJson(route('admin.posts.archive', $id))->assertNoContent();
        $this->assertDatabaseHas('posts', [
            'id' => $id, 'title' => 'Original', 'archived_at' => $archivedAt, 'is_published' => false,
        ]);
        $this->assertSame([], $repository->getPostsForSitemap());
        $this->get(route('posts.show', 'repository-test'))->assertNotFound();
        $this->putJson(route('admin.posts.publish', $id))->assertConflict();

        $this->putJson(route('admin.posts.restore', $id))->assertNoContent();
        $this->putJson(route('admin.posts.restore', $id))->assertNoContent();
        $this->assertDatabaseHas('posts', ['id' => $id, 'archived_at' => null, 'is_published' => false]);
        $this->putJson(route('admin.posts.publish', $id))->assertNoContent();
        $this->putJson(route('admin.posts.restore', $id))->assertNoContent();
        $this->assertDatabaseHas('posts', ['id' => $id, 'archived_at' => null, 'is_published' => true]);

        $this->putJson(route('admin.posts.unpublish', $id))->assertNoContent();
        $this->putJson(route('admin.posts.unpublish', $id))->assertNoContent();
        $this->assertDatabaseHas('posts', ['id' => $id, 'is_published' => false, 'date_published' => null]);
    }

    public function test_post_lifecycle_commands_require_an_admin(): void
    {
        $user = User::findOrFail($this->userId());
        app(PostRepositoryInterface::class)->store($this->postEntity(null, 'Original'), $user->id, []);
        $id = (int) DB::table('posts')->value('id');

        $this->putJson(route('admin.posts.publish', $id))->assertUnauthorized();
        $this->actingAs($user);
        foreach (['publish', 'unpublish', 'archive', 'restore'] as $action) {
            $this->putJson(route('admin.posts.' . $action, $id))->assertForbidden();
        }
    }

    public function test_public_and_category_pagination_exclude_unpublished_posts(): void
    {
        $repository = app(PostRepositoryInterface::class);
        $service = app(PostService::class);
        $userId = $this->userId();
        DB::table('profiles')->insert(['user_id' => $userId, 'avatar' => '/avatar.png', 'public' => true]);
        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'test-category', 'displayname' => 'Test category', 'has_child' => false,
        ]);

        config(['pagination.postsPerPage' => 1]);
        foreach (['first', 'second', 'draft'] as $slug) {
            $repository->store(Post::create(null, $slug, $slug, '', $slug, '', '', ''), $userId, [$categoryId]);

            if ($slug !== 'draft') {
                $service->publish((int) DB::table('posts')->where('slug', $slug)->value('id'));
            }
        }

        $this->assertSame(3, $service->getPaginatedPostsOrderedById(1)->total());
        $this->assertSame(2, $service->paginatePublishedPosts(1)->total());

        $parameters = ['category' => 'test-category', 'id' => 2];
        $this->get(route('category.show', ['category' => 'test-category']))->assertOk();
        $this->get(route('category.paginate', $parameters))->assertOk();
        $this->getJson(route('category.paginate', $parameters))->assertOk()
            ->assertJsonPath('pagination.last', 2)
            ->assertJsonPath('pagination.current', 2)
            ->assertJsonPath('posts.0.slug', 'first');
    }

    public function test_admin_post_pagination_keeps_drafts_and_returns_to_the_first_page(): void
    {
        (new \SeoTableSeeder())->run();
        config(['pagination.postsPerPage' => 1]);
        $admin = User::findOrFail($this->userId());
        $admin->forceFill(['email_verified_at' => now()])->save();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        app(\App\Services\ProfileService::class)->initialize($admin);
        foreach (['First draft', 'Second draft'] as $name) {
            \App\Post::factory()->for($admin)->create([
                'name' => $name, 'is_published' => false, 'date_published' => null,
            ]);
        }

        $this->actingAs($admin)->get(route('admin.posts'))->assertOk()
            ->assertSee('Second draft')->assertDontSee('First draft');
        $this->get(route('admin.posts.paginate', 2))->assertOk()
            ->assertSee('First draft')->assertDontSee('Second draft')
            ->assertSee('href="'.route('admin.posts').'" rel="prev"', false);
        $this->get(route('admin.posts.paginate', 3))->assertNotFound();
    }

    public function test_scheduled_visibility_expires_cached_listings_and_preserves_legacy_posts(): void
    {
        $this->freezeSecond();
        config(['scout.driver' => 'database']);
        $author = User::factory()->create();
        $legacy = \App\Post::factory()->for($author)->create(['name' => 'Visibility fixture', 'views' => 5]);
        $scheduled = \App\Post::factory()->for($author)->create([
            'name' => 'Visibility fixture', 'date_published' => now()->addMinute(),
        ]);
        $archived = \App\Post::factory()->for($author)->create([
            'name' => 'Visibility fixture', 'archived_at' => now(),
        ]);
        $repository = app(PostRepositoryInterface::class);

        $this->assertTrue($legacy->shouldBeSearchable());
        $this->assertFalse($scheduled->shouldBeSearchable());
        $this->assertFalse($archived->shouldBeSearchable());
        $this->get(route('posts.show', $scheduled->slug))->assertNotFound();
        $this->get(route('amp.show', $archived->slug))->assertNotFound();
        $this->assertSame([$legacy->id], array_column($repository->search('Visibility fixture')->items(), 'id'));
        $this->assertSame([$legacy->slug], array_column($repository->getPostsForSitemap(), 'slug'));
        $this->assertSame(5, $repository->getTopPosts(10)[0]['views']);

        $version = Cache::get('post-listings-version');
        $repository->incrementViews($legacy->id);
        $this->assertSame($version, Cache::get('post-listings-version'));
        $this->assertSame(6, $repository->getTopPosts(10)[0]['views']);

        $this->travel(1)->minute();
        $this->assertTrue($scheduled->shouldBeSearchable());
        $this->assertContains($scheduled->id, array_column($repository->search('Visibility fixture')->items(), 'id'));
        $this->assertSame([$scheduled->id, $legacy->id], array_column($repository->getTopPosts(10), 'id'));
        $this->assertSame([$scheduled->slug, $legacy->slug], array_column($repository->getPostsForSitemap(), 'slug'));
    }

    public function test_scheduler_adds_due_posts_to_the_tntsearch_index(): void
    {
        $this->freezeSecond();
        $disk = Storage::fake('scheduled-search');
        config([
            'scout.driver' => 'tntsearch',
            'scout.tntsearch.storage' => $disk->path(''),
        ]);
        $author = User::factory()->create();
        \App\Post::factory()->for($author)->create([
            'name' => 'Baseline post', 'date_published' => now(),
        ]);
        $scheduled = \App\Post::factory()->for($author)->create([
            'name' => 'Scheduled gearbox', 'date_published' => now()->addMinute(),
        ]);
        $repository = app(PostRepositoryInterface::class);

        $this->artisan('posts:sync-scheduled-search')->assertSuccessful();
        $this->assertSame([], $repository->search('gearbox')->items());
        $this->travel(1)->minute();
        $this->artisan('posts:sync-scheduled-search')->assertSuccessful();
        $this->assertSame([$scheduled->id], array_column($repository->search('gearbox')->items(), 'id'));
    }

    private function postEntity(?int $id, string $title): Post
    {
        return Post::create($id, 'repository-test', $title, '', 'Post', '', '', '');
    }

    private function userId(): int
    {
        return DB::table('users')->insertGetId(['username' => 'post-author', 'email' => 'post-author@example.test']);
    }
}
