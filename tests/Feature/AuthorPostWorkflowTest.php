<?php

namespace Tests\Feature;

use App\Category;
use App\Post;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AuthorPostWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_can_schedule_edit_and_unpublish_a_post(): void
    {
        (new \SeoTableSeeder())->run();
        $this->travelTo(Carbon::parse('2026-12-03 12:00:00'));
        $author = $this->author('author');
        $other = $this->author('other');
        $parent = Category::factory()->create(['name' => 'repair', 'displayname' => 'Ремонт', 'has_child' => true]);
        $category = Category::factory()->create(['name' => 'brakes', 'displayname' => 'Тормоза', 'has_child' => false, 'parent_id' => $parent->id]);
        $data = [
            'name' => 'Авторский пост',
            'body' => '<p>Проверка <strong>тормозов</strong> — подробная инструкция о том, как подготовить автомобиль к сезону и не допустить типичных ошибок.</p><script>alert(1)</script>',
            'caption' => '<p>Краткий анонс</p>',
            'category' => $category->id,
            'image_path' => 'https://example.com/brakes.jpg',
            'publication' => 'schedule',
            'publish_at' => '2026-12-03T14:00',
            'user_id' => $other->id,
        ];

        $this->actingAs($author)->get(route('user.posts.create', $author->username))
            ->assertOk()->assertSee('Новый пост');
        $this->post(route('user.posts.store', $author->username), $data)->assertRedirect();
        $post = $author->posts()->sole();
        $edit = route('user.posts.edit', [$author->username, $post]);
        $update = route('user.posts.update', [$author->username, $post]);
        $unpublish = route('user.posts.unpublish', [$author->username, $post]);
        $public = route('posts.show', $post->slug);

        $this->assertSame('2026-12-03 14:00:00', $post->getRawOriginal('date_published'));
        $this->assertStringContainsString('<strong>тормозов</strong>', $post->body);
        $this->assertStringNotContainsString('<script>', $post->body);
        $this->assertEqualsCanonicalizing([$parent->id, $category->id], $post->categories->modelKeys());
        $this->get($edit)->assertOk()->assertSee('Запланирован на');
        $this->get($public)->assertNotFound();

        $this->put($update, array_replace($data, ['name' => 'Обновлённый пост', 'publication' => 'keep']))
            ->assertRedirect($edit);
        $this->assertSame('2026-12-03 14:00:00', $post->fresh()->getRawOriginal('date_published'));

        $this->travelTo(Carbon::parse('2026-12-03 14:00:00'));
        $this->get($public)->assertOk()->assertSee('Обновлённый пост');
        $this->put($unpublish)->assertRedirect($edit);
        $this->get($public)->assertNotFound();
        $this->assertNull($post->fresh()->getRawOriginal('date_published'));

        $this->put($update, array_replace($data, ['publication' => 'now']))->assertRedirect($edit);
        $this->get($public)->assertOk();
    }

    public function test_author_actions_require_verification_and_ownership(): void
    {
        $author = $this->author('author');
        $other = $this->author('other');
        $unverified = User::factory()->create(['username' => 'unverified']);
        $post = Post::factory()->for($author)->create();

        $this->postJson(route('user.posts.store', $author->username))->assertUnauthorized();
        $this->actingAs($unverified)->postJson(route('user.posts.store', $unverified->username))->assertForbidden();
        $this->actingAs($other)->get(route('user.posts.index', $author->username))->assertForbidden();

        $params = [$other->username, $post];
        $this->get(route('user.posts.edit', $params))->assertForbidden();
        $this->putJson(route('user.posts.update', $params))->assertForbidden();
        $this->putJson(route('user.posts.unpublish', $params))->assertForbidden();

        $this->get(route('user.posts.index', $other->username))->assertOk()->assertDontSee($post->name);
        $this->assertTrue($post->fresh()->isPublished());
    }

    public function test_author_can_save_a_draft_but_cannot_schedule_in_the_past_or_release_an_archived_post(): void
    {
        $author = $this->author('author');
        $category = Category::factory()->create(['name' => 'trips', 'displayname' => 'Поездки', 'has_child' => false]);
        $data = [
            'name' => 'Черновик',
            'body' => '<p>Текст поста о поездке на выходные: маршрут, остановки, расход топлива и советы, которые пригодятся каждому водителю.</p>',
            'caption' => 'Анонс',
            'category' => $category->id,
            'image_path' => 'https://example.com/trip.jpg',
            'publication' => 'schedule',
            'publish_at' => now()->subHour()->format('Y-m-d\TH:i'),
        ];

        $this->actingAs($author)->postJson(route('user.posts.store', $author->username), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('publish_at');
        $this->assertDatabaseCount('posts', 0);
        $this->post(route('user.posts.store', $author->username), array_replace($data, ['publication' => 'keep']))
            ->assertRedirect();
        $post = $author->posts()->sole();
        $this->assertFalse($post->isPublished());
        $post->archived_at = now();
        $post->save();

        $this->putJson(route('user.posts.update', [$author->username, $post]), array_replace($data, ['publication' => 'now']))
            ->assertConflict();
        $this->assertFalse($post->fresh()->isPublished());
    }

    private function author(string $username): User
    {
        $author = User::factory()->create(['username' => $username, 'email_verified_at' => now()]);
        $author->profile()->update(['public' => true]);

        return $author;
    }
}
