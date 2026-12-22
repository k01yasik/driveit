<?php

namespace Tests\Feature\Admin;

use App\ModerationLog;
use App\Post;
use App\PostModeration;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PostsModerationTest extends TestCase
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

        $this->admin = $this->makeUser('m.orlov', 'Михаил', 'Орлов');
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->author = $this->makeUser('a.vetrova', 'Алина', 'Ветрова');

        $this->post = Post::factory()->for($this->author)->create([
            'name' => 'Запись автора',
            'title' => 'Запись автора',
            'slug' => 'author-post',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-20 10:00:00'),
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_admin_can_submit_approve_reject_and_return_post(): void
    {
        $this->get(route('posts.show', 'author-post'))->assertOk()->assertSee('Запись автора');

        $this->actingAs($this->admin)
            ->from(route('admin.posts'))
            ->post(route('admin.posts.moderation', ['id' => $this->post->id]), ['action' => 'submit'])
            ->assertRedirect(route('admin.posts'))
            ->assertSessionHas('admin_status');

        $this->post->refresh();
        $this->assertSame(Post::MODERATION_PENDING, $this->post->moderation_status);
        $this->assertNotNull($this->post->submitted_at);
        $this->assertDatabaseHas('post_moderations', ['post_id' => $this->post->id, 'action' => 'submitted']);
        $this->assertDatabaseHas('moderation_logs', ['action' => 'post.submitted', 'subject_id' => $this->post->id]);
        $this->get(route('posts.show', 'author-post'))->assertNotFound();

        $this->post(route('admin.posts.moderation', ['id' => $this->post->id]), ['action' => 'approve'])
            ->assertRedirect();
        $this->post->refresh();
        $this->assertSame(Post::MODERATION_APPROVED, $this->post->moderation_status);
        $this->assertSame($this->admin->id, (int) $this->post->moderated_by);
        $this->assertNotNull($this->post->moderated_at);
        $this->assertDatabaseHas('post_moderations', ['post_id' => $this->post->id, 'action' => 'approved', 'moderator_id' => $this->admin->id]);
        $this->get(route('posts.show', 'author-post'))->assertOk();

        $titles = $this->author->notifications()->get()->pluck('data.title')->all();
        $this->assertContains('Публикация одобрена', $titles);

        $this->post(route('admin.posts.moderation', ['id' => $this->post->id]), ['action' => 'reject', 'reason' => ''])
            ->assertSessionHasErrors('reason');
        $this->assertSame(Post::MODERATION_APPROVED, $this->post->fresh()->moderation_status);

        $this->post(route('admin.posts.moderation', ['id' => $this->post->id]), [
            'action' => 'reject',
            'reason' => 'Нарушение правил оформления',
        ])->assertRedirect();

        $this->post->refresh();
        $this->assertSame(Post::MODERATION_REJECTED, $this->post->moderation_status);
        $this->assertFalse((bool) $this->post->is_published);
        $this->assertSame('Нарушение правил оформления', $this->post->moderation_reason);
        $this->assertDatabaseHas('post_moderations', ['post_id' => $this->post->id, 'action' => 'rejected']);
        $this->get(route('posts.show', 'author-post'))->assertNotFound();

        $rejected = $this->author->notifications()->get()->first(
            fn ($notification): bool => ($notification->data['title'] ?? null) === 'Публикация отклонена'
        );
        $this->assertNotNull($rejected);
        $this->assertStringContainsString('Нарушение правил оформления', $rejected->data['body']);

        $this->post(route('admin.posts.moderation', ['id' => $this->post->id]), ['action' => 'submit'])->assertRedirect();
        $this->post(route('admin.posts.moderation', ['id' => $this->post->id]), ['action' => 'revision'])
            ->assertSessionHasErrors('reason');
        $this->post(route('admin.posts.moderation', ['id' => $this->post->id]), [
            'action' => 'revision',
            'reason' => 'Добавьте фото',
        ])->assertRedirect();

        $this->post->refresh();
        $this->assertSame(Post::MODERATION_REVISION, $this->post->moderation_status);
        $this->assertSame('Добавьте фото', $this->post->moderation_reason);
        $this->assertDatabaseHas('post_moderations', ['post_id' => $this->post->id, 'action' => 'revision', 'reason' => 'Добавьте фото']);
        $this->assertContains(
            'Публикация возвращена на доработку',
            $this->author->notifications()->get()->pluck('data.title')->all()
        );
        $this->assertDatabaseHas('moderation_logs', ['action' => 'post.revision', 'subject_id' => $this->post->id]);

        $this->post(route('admin.posts.moderation', ['id' => $this->post->id]), ['action' => 'explode'])
            ->assertSessionHasErrors('action');
    }

    public function test_pending_posts_tab_counter_and_overview_use_real_moderation_data(): void
    {
        $pending = Post::factory()->for($this->author)->create([
            'name' => 'Ждёт проверки',
            'title' => 'Ждёт проверки',
            'moderation_status' => Post::MODERATION_PENDING,
            'is_published' => true,
            'date_published' => now()->subHour(),
        ]);

        $this->actingAs($this->admin)->get(route('admin.posts', ['moderation' => 'pending']))
            ->assertOk()
            ->assertSee('Ждёт проверки')
            ->assertDontSee('Запись автора')
            ->assertSee('На проверке')
            ->assertSee(route('admin.posts.moderation', ['id' => $pending->id]), false)
            ->assertSee('Одобрить')
            ->assertSee('Отклонить')
            ->assertViewHas('tabs', function (array $tabs): bool {
                $byLabel = collect($tabs)->keyBy('label');

                return $byLabel['На проверке']['count'] === 1
                    && $byLabel['На проверке']['active'] === true
                    && $byLabel['На проверке']['href'] === route('admin.posts', ['moderation' => 'pending']);
            });

        $this->get(route('admin.index'))
            ->assertOk()
            ->assertViewHas('moderation', function (array $moderation): bool {
                return $moderation['posts'] === 1;
            });
    }

    public function test_author_edit_of_published_post_sends_it_back_to_moderation(): void
    {
        $category = \App\Category::factory()->create(['name' => 'repair', 'displayname' => 'Ремонт', 'has_child' => false]);
        $data = [
            'name' => 'Запись автора',
            'body' => '<p>Проверка тормозов и подготовка автомобиля к сезону: подробный рассказ о том, что стоит проверить до первой поездки.</p>',
            'caption' => '<p>Анонс</p>',
            'category' => $category->id,
            'image_path' => 'https://example.com/cover.jpg',
            'publication' => 'keep',
        ];

        $this->actingAs($this->author)
            ->put(route('user.posts.update', [$this->author->username, $this->post]), $data)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->post->refresh();
        $this->assertSame(Post::MODERATION_PENDING, $this->post->moderation_status);
        $this->assertDatabaseHas('post_moderations', ['post_id' => $this->post->id, 'action' => 'resubmitted']);
        $this->assertDatabaseHas('moderation_logs', ['action' => 'post.resubmitted', 'subject_id' => $this->post->id]);
        $this->assertSame(1, ModerationLog::where('action', 'post.resubmitted')->count());
        $this->assertSame(1, PostModeration::where('post_id', $this->post->id)->count());
        $this->get(route('posts.show', 'author-post'))->assertNotFound();
    }

    private function makeUser(string $username, string $first, string $last): User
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

        return User::findOrFail($id);
    }
}
