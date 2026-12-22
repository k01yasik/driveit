<?php

namespace Tests\Feature\Admin;

use App\Comment;
use App\Post;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CommentsModerationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $author;
    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-22 12:00:00');
        (new \SeoTableSeeder())->run();

        $this->admin = $this->makeUser('m.orlov', 'Михаил', 'Орлов', 'admin');
        $this->author = $this->makeUser('a.vetrova', 'Алина', 'Ветрова');

        $this->post = Post::factory()->for($this->author)->create([
            'name' => 'Запись для комментариев',
            'title' => 'Запись для комментариев',
            'slug' => 'comments-post',
            'is_published' => true,
            'date_published' => now()->subDay(),
            'moderation_status' => Post::MODERATION_APPROVED,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_hidden_and_spam_tabs_show_only_matching_comments_with_real_counts(): void
    {
        $published = $this->seedComment('Опубликованный текст', Comment::STATUS_PUBLISHED);
        $pending = $this->seedComment('На проверке текст', Comment::STATUS_PENDING);
        $hidden = $this->seedComment('Скрытый текст', Comment::STATUS_HIDDEN);
        $spam = $this->seedComment('Спамный текст', Comment::STATUS_SPAM);

        $this->actingAs($this->admin)->get(route('admin.comments.hidden'))
            ->assertOk()
            ->assertSee('Скрытый текст')
            ->assertDontSee('Спамный текст')
            ->assertDontSee('Опубликованный текст')
            ->assertSeeInOrder(['href="' . route('admin.comments.hidden') . '"', 'admin-tabs__item is-active'], false);

        $this->get(route('admin.comments.spam'))
            ->assertOk()
            ->assertSee('Спамный текст')
            ->assertDontSee('Скрытый текст')
            ->assertSeeInOrder(['href="' . route('admin.comments.spam') . '"', 'admin-tabs__item is-active'], false);

        $response = $this->get(route('admin.comments'));
        $response->assertOk()
            ->assertSee('Опубликованный текст')
            ->assertSee('На проверке текст')
            ->assertViewHas('tabs', function (array $tabs): bool {
                $byLabel = collect($tabs)->keyBy('label');

                return $byLabel['Все']['count'] === 4
                    && $byLabel['Опубликовано']['count'] === 1
                    && $byLabel['На проверке']['count'] === 1
                    && $byLabel['Скрытые']['count'] === 1
                    && $byLabel['Спам']['count'] === 1
                    && $byLabel['Скрытые']['href'] === route('admin.comments.hidden')
                    && $byLabel['Спам']['href'] === route('admin.comments.spam');
            });
    }

    public function test_admin_can_change_comment_status_and_public_site_respects_it(): void
    {
        $comment = $this->seedComment('Комментарий для модерации', Comment::STATUS_PUBLISHED);

        $this->get(route('posts.show', 'comments-post'))->assertOk()->assertSee('Комментарий для модерации');

        $this->actingAs($this->admin)
            ->from(route('admin.comments'))
            ->post(route('admin.comments.status', ['comment' => $comment->id]), ['status' => 'hidden'])
            ->assertRedirect(route('admin.comments'))
            ->assertSessionHas('admin_status');

        $comment->refresh();
        $this->assertSame(Comment::STATUS_HIDDEN, $comment->status);
        $this->assertFalse((bool) $comment->is_verified);
        $this->assertDatabaseHas('moderation_logs', ['action' => 'comment.hidden', 'subject_id' => $comment->id]);

        $this->get(route('posts.show', 'comments-post'))->assertOk()->assertDontSee('Комментарий для модерации');

        $this->post(route('admin.comments.status', ['comment' => $comment->id]), ['status' => 'spam'])->assertRedirect();
        $this->assertSame(Comment::STATUS_SPAM, $comment->fresh()->status);
        $this->assertFalse((bool) $comment->fresh()->is_verified);

        $this->post(route('admin.comments.status', ['comment' => $comment->id]), ['status' => 'pending'])->assertRedirect();
        $this->assertSame(Comment::STATUS_PENDING, $comment->fresh()->status);
        $this->assertFalse((bool) $comment->fresh()->is_verified);

        $this->post(route('admin.comments.status', ['comment' => $comment->id]), ['status' => 'published'])->assertRedirect();
        $this->assertSame(Comment::STATUS_PUBLISHED, $comment->fresh()->status);
        $this->assertTrue((bool) $comment->fresh()->is_verified);
        $this->get(route('posts.show', 'comments-post'))->assertOk()->assertSee('Комментарий для модерации');

        $this->post(route('admin.comments.status', ['comment' => $comment->id]), ['status' => 'unknown'])
            ->assertSessionHasErrors('status');
    }

    public function test_bulk_actions_support_spam_and_restore(): void
    {
        $first = $this->seedComment('Первый спам', Comment::STATUS_PUBLISHED);
        $second = $this->seedComment('Второй спам', Comment::STATUS_PUBLISHED);

        $this->actingAs($this->admin)
            ->from(route('admin.comments'))
            ->post(route('admin.comments.bulk'), [
                'ids' => [$first->id, $second->id],
                'action' => 'spam',
            ])
            ->assertRedirect(route('admin.comments'))
            ->assertSessionHas('admin_status');

        $this->assertSame(Comment::STATUS_SPAM, $first->fresh()->status);
        $this->assertSame(Comment::STATUS_SPAM, $second->fresh()->status);
        $this->assertFalse((bool) $first->fresh()->is_verified);

        $this->post(route('admin.comments.bulk'), [
            'ids' => [$first->id],
            'action' => 'pending',
        ])->assertRedirect();

        $this->assertSame(Comment::STATUS_PENDING, $first->fresh()->status);
        $this->assertSame(Comment::STATUS_SPAM, $second->fresh()->status);

        $this->post(route('admin.comments.bulk'), [
            'ids' => [$first->id],
            'action' => 'hide',
        ])->assertRedirect();
        $this->assertSame(Comment::STATUS_HIDDEN, $first->fresh()->status);
    }

    public function test_stop_words_flag_new_comment_as_spam_and_links_need_review(): void
    {
        app(\App\Services\SettingsService::class)->setMany(['moderation.comment_interval' => 0]);

        $this->actingAs($this->author)
            ->postJson(route('comment.store'), [
                'post' => $this->post->id,
                'message' => 'Лучшее казино города, заходите',
                'level' => 0,
            ])
            ->assertOk();

        $spam = Comment::query()->latest('id')->firstOrFail();
        $this->assertSame(Comment::STATUS_SPAM, $spam->status);
        $this->assertFalse((bool) $spam->is_verified);
        $this->assertStringContainsString('казино', (string) $spam->moderation_reason);

        $this->postJson(route('comment.store'), [
            'post' => $this->post->id,
            'message' => 'Подробности тут https://example.com/page',
            'level' => 0,
        ])->assertOk();

        $link = Comment::query()->latest('id')->firstOrFail();
        $this->assertSame(Comment::STATUS_PENDING, $link->status);
        $this->assertStringContainsString('ссылку', (string) $link->moderation_reason);

        $this->postJson(route('comment.store'), [
            'post' => $this->post->id,
            'message' => 'Обычный полезный комментарий',
            'level' => 0,
        ])->assertOk();

        $normal = Comment::query()->latest('id')->firstOrFail();
        $this->assertSame(Comment::STATUS_PENDING, $normal->status);
        $this->assertFalse((bool) $normal->is_verified);
    }

    public function test_editing_published_comment_returns_it_to_pending_moderation(): void
    {
        $comment = $this->seedComment('Исходный опубликованный текст', Comment::STATUS_PUBLISHED);

        $this->actingAs($this->author)
            ->patch(route('user.comment.update', [$this->author->username, $comment->id]), [
                'message' => 'Изменённый текст комментария',
            ])
            ->assertRedirect();

        $comment->refresh();
        $this->assertSame(Comment::STATUS_PENDING, $comment->status);
        $this->assertFalse((bool) $comment->is_verified);
        $this->assertStringContainsString('Изменённый', $comment->message);
    }

    private function seedComment(string $text, string $status): Comment
    {
        $verified = $status === Comment::STATUS_PUBLISHED;
        $id = DB::table('comments')->insertGetId([
            'post_id' => $this->post->id,
            'user_id' => $this->author->id,
            'message' => $text,
            'is_verified' => $verified,
            'status' => $status,
            'level' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Comment::findOrFail($id);
    }

    private function makeUser(string $username, string $first, string $last, ?string $role = null): User
    {
        $id = DB::table('users')->insertGetId([
            'username' => $username,
            'email' => $username . '@example.test',
            'email_verified_at' => now(),
            'password' => bcrypt('secret'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('profiles')->insert([
            'user_id' => $id,
            'avatar' => '/avatar.png',
            'public' => true,
            'first_name' => $first,
            'last_name' => $last,
        ]);
        $user = User::findOrFail($id);
        if ($role !== null) {
            $user->assignRole(Role::findOrCreate($role, 'web'));
        }

        return $user;
    }
}
