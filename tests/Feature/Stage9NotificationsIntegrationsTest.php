<?php

namespace Tests\Feature;

use App\Comment;
use App\Notifications\MentionNotification;
use App\Notifications\NotificationDigest;
use App\Notifications\PostCommentPublished;
use App\Post;
use App\Services\CommentModerationService;
use App\Services\SettingsService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Stage9NotificationsIntegrationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'stage9.admin',
            'email' => 'stage9@example.com',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    public function test_mention_in_comment_notifies_mentioned_user_on_publish(): void
    {
        Notification::fake();
        $author = User::factory()->create(['username' => 'post.author', 'email' => 'pa@example.com', 'email_verified_at' => now()]);
        $commenter = User::factory()->create(['username' => 'comment.author', 'email' => 'ca@example.com', 'email_verified_at' => now()]);
        $mentioned = User::factory()->create(['username' => 'target.user', 'email' => 'tu@example.com', 'email_verified_at' => now()]);

        $post = Post::factory()->for($author)->create(['is_published' => true, 'date_published' => now()->subDay()]);
        $commentId = DB::table('comments')->insertGetId([
            'user_id' => $commenter->id,
            'post_id' => $post->id,
            'message' => 'Привет, @target.user! Посмотри запись.',
            'is_verified' => false,
            'status' => Comment::STATUS_PENDING,
            'level' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(CommentModerationService::class)->setStatus(Comment::query()->findOrFail($commentId), Comment::STATUS_PUBLISHED, $this->admin);

        Notification::assertSentTo($mentioned, MentionNotification::class);
        Notification::assertNotSentTo($commenter, MentionNotification::class);
    }

    public function test_individual_notification_preferences_filter_channels(): void
    {
        $user = User::factory()->create(['username' => 'pref.user', 'email' => 'pref@example.com', 'email_verified_at' => now()]);
        $user->forceFill(['notification_preferences' => [
            'member_comment' => ['site' => false, 'mail' => true],
        ]])->save();

        $post = Post::factory()->for($this->admin)->create(['is_published' => true, 'date_published' => now()->subDay()]);
        $commentId = DB::table('comments')->insertGetId([
            'user_id' => $user->id, 'post_id' => $post->id, 'message' => 'Текст',
            'is_verified' => true, 'status' => Comment::STATUS_PUBLISHED, 'level' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $notification = new PostCommentPublished(Comment::query()->findOrFail($commentId));

        $channels = $notification->via($user);
        $this->assertNotContains('database', $channels);
        $this->assertNotContains('broadcast', $channels);
        $this->assertContains('mail', $channels);

        $this->actingAs($user)->post(route('user.settings.notifications', ['username' => $user->username]), [
            'prefs' => [
                'member_comment' => ['site' => '1', 'mail' => '0'],
                'member_reply' => ['site' => '1', 'mail' => '0'],
                'member_mention' => ['site' => '1', 'mail' => '0'],
                'member_subscriber' => ['site' => '0', 'mail' => '0'],
            ],
        ])->assertRedirect(route('user.settings', $user->username));
        $this->assertTrue($user->fresh()->notificationPreference('member_comment', 'site'));
        $this->assertFalse($user->fresh()->notificationPreference('member_comment', 'mail'));
    }

    public function test_digest_command_sends_summary_for_unread_notifications(): void
    {
        Notification::fake();
        $user = User::factory()->create(['username' => 'digest.user', 'email' => 'digest@example.com', 'email_verified_at' => now()]);
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\PostCommentPublished',
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'data' => json_encode(['title' => 'Новый комментарий', 'body' => 'Текст', 'url' => null]),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(SettingsService::class)->setMany(['notifications.frequency' => 'daily']);
        $this->artisan('notifications:digest --force')->assertSuccessful();

        Notification::assertSentTo($user, NotificationDigest::class);

        // Повторный запуск в тот же день не дублирует сводку.
        $this->artisan('notifications:digest --force')->assertSuccessful();
        Notification::assertSentToTimes($user, NotificationDigest::class, 1);
    }

    public function test_integration_health_check_saves_and_displays_results(): void
    {
        $this->actingAs($this->admin)->post(route('admin.settings.integrations.check'))
            ->assertRedirect(route('admin.settings.integrations'));

        $health = app(SettingsService::class)->get('integrations.health');
        $this->assertIsArray($health);
        $this->assertArrayHasKey('ga', $health);
        $this->assertArrayHasKey('metrika', $health);
        $this->assertArrayHasKey('smtp', $health);
        $this->assertArrayHasKey('recaptcha', $health);

        $this->actingAs($this->admin)->get(route('admin.settings.integrations'))
            ->assertOk()
            ->assertSee('Проверить подключения')
            ->assertSee('Результаты последней проверки');
    }
}
