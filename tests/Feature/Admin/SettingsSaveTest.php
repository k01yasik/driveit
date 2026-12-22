<?php

namespace Tests\Feature\Admin;

use App\Comment;
use App\Category;
use App\ModerationLog;
use App\Notifications\PostCommentPublished;
use App\Post;
use App\Report;
use App\Services\SettingsService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SettingsSaveTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-22 12:00:00');
        (new \SeoTableSeeder())->run();

        $this->admin = $this->makeUser('m.orlov', 'Михаил', 'Орлов');
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->author = $this->makeUser('a.vetrova', 'Алина', 'Ветрова');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_general_settings_are_saved_and_applied(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.settings.update', ['tab' => 'general']), [
            'settings_site_name' => 'DriveIt Club',
            'settings_site_description' => 'Новое описание сайта',
            'settings_site_url' => 'https://club.driveit.site',
            'settings_site_email' => 'club@driveit.site',
            'settings_language' => 'ru',
            'settings_timezone' => 'ekb',
            'settings_registration' => '1',
            'settings_email_verification' => '1',
            // maintenance выключен (чекбокс не отправлен)
        ]);

        $response->assertRedirect(route('admin.settings'))->assertSessionHas('admin_status');

        $settings = app(SettingsService::class);
        $this->assertSame('DriveIt Club', $settings->get('general.site_name'));
        $this->assertSame('Новое описание сайта', $settings->get('general.site_description'));
        $this->assertSame('ekb', $settings->get('general.timezone'));
        $this->assertFalse($settings->get('general.maintenance'));
        $this->assertDatabaseHas('settings', ['key' => 'general.site_name']);

        $this->assertSame('DriveIt Club', config('app.name'));
        $this->assertSame('Asia/Yekaterinburg', config('app.timezone'));

        $this->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('value="DriveIt Club"', false)
            ->assertSee('value="https://club.driveit.site"', false)
            ->assertSee('value="club@driveit.site"', false);
    }

    public function test_general_validation_rejects_invalid_values(): void
    {
        $this->actingAs($this->admin)->post(route('admin.settings.update', ['tab' => 'general']), [
            'settings_site_name' => '',
            'settings_site_url' => 'not-a-url',
            'settings_site_email' => 'not-email',
            'settings_language' => 'de',
            'settings_timezone' => 'ny',
        ])->assertSessionHasErrors([
            'settings_site_name', 'settings_site_url', 'settings_site_email', 'settings_language', 'settings_timezone',
        ]);
    }

    public function test_maintenance_mode_returns_503_for_guests_but_not_for_admin(): void
    {
        app(SettingsService::class)->setMany(['general.maintenance' => true]);

        $this->get(route('page.home'))->assertStatus(503)->assertSee('Сайт на техническом обслуживании');
        $this->get(route('posts.index'))->assertStatus(503);
        $this->actingAs($this->admin)->get(route('page.home'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.index'))->assertOk();

        app(SettingsService::class)->setMany(['general.maintenance' => false]);
        $this->get(route('page.home'))->assertOk();
    }

    public function test_registration_and_email_verification_settings_are_applied(): void
    {
        app(SettingsService::class)->setMany(['general.registration' => false]);
        $this->get(route('register'))->assertNotFound();
        $this->post(route('register'), [
            'username' => 'newbie',
            'email' => 'newbie@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertNotFound();

        app(SettingsService::class)->setMany([
            'general.registration' => true,
            'general.email_verification' => false,
        ]);

        $this->get(route('register'))->assertOk();
        $this->post(route('register'), [
            'username' => 'newbie',
            'email' => 'newbie@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect();

        $user = User::where('username', 'newbie')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_logo_and_favicon_uploads_are_stored_and_saved(): void
    {
        $logo = UploadedFile::fake()->create('logo.png', 20, 'image/png');
        $favicon = UploadedFile::fake()->create('favicon.png', 10, 'image/png');

        $this->actingAs($this->admin)->post(route('admin.settings.update', ['tab' => 'general']), [
            'settings_site_name' => 'DriveIt',
            'settings_site_description' => 'Описание',
            'settings_site_url' => 'https://driveit.site',
            'settings_site_email' => 'info@driveit.site',
            'settings_language' => 'ru',
            'settings_timezone' => 'msk',
            'settings_logo_upload' => $logo,
            'settings_favicon_upload' => $favicon,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $settings = app(SettingsService::class);
        $logoPath = (string) $settings->get('general.logo');
        $faviconPath = (string) $settings->get('general.favicon');

        $this->assertStringStartsWith('images/settings/logo-', $logoPath);
        $this->assertStringStartsWith('images/settings/favicon-', $faviconPath);
        $this->assertFileExists(public_path($logoPath));
        $this->assertFileExists(public_path($faviconPath));

        @unlink(public_path($logoPath));
        @unlink(public_path($faviconPath));
    }

    public function test_publication_limits_are_enforced_for_authors(): void
    {
        $this->actingAs($this->admin)->post(route('admin.settings.update', ['tab' => 'publications']), [
            'publications_publisher' => 'verified',
            'publications_edit_own' => '1',
            'publications_unpublish_own' => '1',
            'publications_scheduled' => '1',
            'publications_timezone' => 'msk',
            'publications_default_state' => 'now',
            'publications_title_max' => 20,
            'publications_text_min' => 50,
            'publications_photos_limit' => 10,
            'publications_file_size' => 5,
            'publications_formats' => ['png'],
            'publications_compress' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $category = Category::factory()->create(['name' => 'repair', 'displayname' => 'Ремонт', 'has_child' => false]);
        $base = [
            'name' => 'Очень длинный заголовок для проверки лимита',
            'body' => '<p>Коротко</p>',
            'caption' => '<p>Анонс</p>',
            'category' => $category->id,
            'image_path' => 'https://example.com/cover.jpg',
            'publication' => 'now',
        ];

        $this->actingAs($this->author)
            ->postJson(route('user.posts.store', $this->author->username), $base)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'body']);

        $valid = array_replace($base, [
            'name' => 'Короткий заголовок',
            'body' => '<p>' . str_repeat('Достаточно длинный текст записи. ', 5) . '</p>',
        ]);
        $this->postJson(route('user.posts.store', $this->author->username), $valid)->assertStatus(302);
        $this->assertDatabaseHas('posts', ['name' => 'Короткий заголовок']);

        // Отключение отложенной публикации и запрет редактирования своих записей.
        $this->actingAs($this->admin)->post(route('admin.settings.update', ['tab' => 'publications']), [
            'publications_publisher' => 'verified',
            'publications_edit_own' => '0',
            'publications_unpublish_own' => '1',
            'publications_scheduled' => '0',
            'publications_timezone' => 'msk',
            'publications_default_state' => 'now',
            'publications_title_max' => 120,
            'publications_text_min' => 0,
            'publications_photos_limit' => 10,
            'publications_file_size' => 10,
            'publications_formats' => ['jpeg', 'png'],
            'publications_compress' => '1',
        ])->assertRedirect();

        $this->actingAs($this->author)
            ->postJson(route('user.posts.store', $this->author->username), array_replace($valid, [
                'publication' => 'schedule',
                'publish_at' => '2026-12-23T10:00',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['publication']);

        $post = Post::where('name', 'Короткий заголовок')->firstOrFail();
        $this->actingAs($this->author)
            ->get(route('user.posts.edit', [$this->author->username, $post]))
            ->assertForbidden();

        // Публиковать могут только администраторы.
        $this->actingAs($this->admin)->post(route('admin.settings.update', ['tab' => 'publications']), [
            'publications_publisher' => 'admins',
            'publications_edit_own' => '1',
            'publications_unpublish_own' => '1',
            'publications_scheduled' => '1',
            'publications_timezone' => 'msk',
            'publications_default_state' => 'now',
            'publications_title_max' => 120,
            'publications_text_min' => 0,
            'publications_photos_limit' => 10,
            'publications_file_size' => 10,
            'publications_formats' => ['jpeg', 'png'],
            'publications_compress' => '1',
        ])->assertRedirect();

        $this->actingAs($this->author)
            ->get(route('user.posts.create', $this->author->username))
            ->assertForbidden();
    }

    public function test_moderation_settings_control_comments_and_reports(): void
    {
        $post = Post::factory()->for($this->author)->create([
            'name' => 'Запись для настроек',
            'title' => 'Запись для настроек',
            'slug' => 'settings-post',
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);

        $this->actingAs($this->admin)->post(route('admin.settings.update', ['tab' => 'moderation']), [
            'moderation_post_rule' => 'none',
            'moderation_recheck_posts' => '1',
            'moderation_reject_reason' => '1',
            'moderation_block_repeats' => '1',
            'moderation_comment_interval' => 0,
            'moderation_stop_words' => 'реклама, казино',
            'moderation_comment_rule' => 'all',
            'moderation_check_links' => '1',
            'moderation_recheck_comments' => '1',
            'moderation_accept_reports' => '1',
            'moderation_report_action' => 'hide',
            'moderation_report_threshold' => 2,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $settings = app(SettingsService::class);
        $this->assertSame(['реклама', 'казино'], $settings->get('moderation.stop_words'));

        $this->actingAs($this->author)->postJson(route('comment.store'), [
            'post' => $post->id,
            'message' => 'Тут реклама вашего магазина',
            'level' => 0,
        ])->assertOk();
        $spam = Comment::query()->latest('id')->firstOrFail();
        $this->assertSame(Comment::STATUS_SPAM, $spam->status);
        $this->assertStringContainsString('реклама', (string) $spam->moderation_reason);

        // Слишком частые комментарии блокируются после включения интервала.
        $this->actingAs($this->author)->postJson(route('comment.store'), [
            'post' => $post->id,
            'message' => 'Обычный комментарий',
            'level' => 0,
        ])->assertOk();

        $settings->setMany(['moderation.comment_interval' => 300]);
        $this->postJson(route('comment.store'), [
            'post' => $post->id,
            'message' => 'Ещё один комментарий',
            'level' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors('message');

        // Приём жалоб можно отключить.
        $settings->setMany(['moderation.accept_reports' => false]);
        $this->actingAs($this->admin)->post(route('reports.store'), [
            'reportable_type' => 'post',
            'reportable_id' => $post->id,
            'reason' => 'spam',
        ])->assertForbidden();
    }

    public function test_report_threshold_auto_hides_content(): void
    {
        $post = Post::factory()->for($this->author)->create([
            'name' => 'Спорная запись',
            'title' => 'Спорная запись',
            'slug' => 'disputed-post',
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);

        app(SettingsService::class)->setMany([
            'moderation.report_action' => 'hide',
            'moderation.report_threshold' => 2,
        ]);

        $second = $this->makeUser('p.sidorov', 'Павел', 'Сидоров');

        $this->actingAs($this->admin)->post(route('reports.store'), [
            'reportable_type' => 'post',
            'reportable_id' => $post->id,
            'reason' => 'spam',
        ])->assertSessionHasNoErrors();
        $this->assertTrue((bool) $post->fresh()->is_published);

        $this->actingAs($second)->post(route('reports.store'), [
            'reportable_type' => 'post',
            'reportable_id' => $post->id,
            'reason' => 'spam',
        ])->assertSessionHasNoErrors();

        $this->assertFalse((bool) $post->fresh()->is_published);
        $this->assertDatabaseHas('moderation_logs', ['action' => 'report.auto_hidden']);
    }

    public function test_notification_settings_control_channels_and_sender(): void
    {
        $this->actingAs($this->admin)->post(route('admin.settings.update', ['tab' => 'notifications']), [
            'notifications_frequency' => 'weekly',
            'notifications_send_time' => '10:30',
            'notifications_timezone' => 'msk',
            'notifications_member_preferences' => '1',
            'notifications_sender_name' => 'DriveIt Bot',
            'notifications_sender_email' => 'bot@driveit.site',
            'notifications_member_comment_site' => '0',
            'notifications_member_comment_mail' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $settings = app(SettingsService::class);
        $this->assertSame('weekly', $settings->get('notifications.frequency'));
        $this->assertSame('10:30', $settings->get('notifications.send_time'));
        $this->assertFalse($settings->get('notifications.member_comment_site'));
        $this->assertTrue($settings->get('notifications.member_comment_mail'));
        $this->assertSame('DriveIt Bot', config('mail.from.name'));
        $this->assertSame('bot@driveit.site', config('mail.from.address'));

        $post = Post::factory()->for($this->author)->create([
            'name' => 'Запись для уведомления',
            'title' => 'Запись для уведомления',
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);
        $commenter = $this->makeUser('c.reader', 'Иван', 'Читатель');
        $comment = new Comment();
        $comment->post_id = $post->id;
        $comment->user_id = $commenter->id;
        $comment->message = 'Комментарий';
        $comment->is_verified = true;
        $comment->status = Comment::STATUS_PUBLISHED;
        $comment->level = 0;
        $comment->save();

        $notification = new PostCommentPublished($comment->load('user.profile'));
        $this->assertSame(['mail'], $notification->via($this->author));

        $settings->setMany([
            'notifications.member_comment_site' => true,
            'notifications.member_comment_mail' => false,
        ]);
        $this->assertSame(['database', 'broadcast'], $notification->via($this->author));

        $settings->setMany([
            'notifications.member_comment_site' => false,
            'notifications.member_comment_mail' => false,
        ]);
        $this->assertSame([], $notification->via($this->author));
    }

    public function test_security_settings_apply_login_limits_and_logging(): void
    {
        $this->actingAs($this->admin)->post(route('admin.settings.update', ['tab' => 'security']), [
            'security_limit_logins' => '1',
            'security_failed_attempts' => 2,
            'security_lockout_time' => '30',
            'security_captcha_suspicious' => '1',
            'security_idle_timeout' => '15',
            'security_sessions_on_password' => '1',
            'security_multi_device' => '1',
            'security_2fa_roles' => 'staff',
            'security_2fa_method' => 'app',
            'security_2fa_backup' => '1',
            'security_log_retention' => '90',
            'security_log_admin' => '1',
            'security_log_failed' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $settings = app(SettingsService::class);
        $this->assertSame(2, $settings->get('security.failed_attempts'));
        $this->assertSame(30, $settings->get('security.lockout_time'));
        $this->assertSame(15, config('session.lifetime'));

        auth()->logout();
        RateLimiter::clear('a.vetrova|127.0.0.1');

        for ($i = 0; $i < 2; $i++) {
            $this->post(route('login'), ['username' => 'a.vetrova', 'password' => 'wrong'])->assertStatus(302);
        }
        $this->assertDatabaseHas('moderation_logs', ['action' => 'auth.failed']);

        $locked = $this->post(route('login'), ['username' => 'a.vetrova', 'password' => 'wrong']);
        $locked->assertSessionHasErrors('username');
        $this->assertStringContainsString('Слишком много попыток', (string) session('errors')->first('username'));

        // Отключение ограничения снимает блокировку.
        $settings->setMany(['security.limit_logins' => false]);
        $unlocked = $this->post(route('login'), ['username' => 'a.vetrova', 'password' => 'wrong']);
        $unlocked->assertSessionHasErrors('username');
        $this->assertStringNotContainsString('Слишком много попыток', (string) session('errors')->first('username'));

        $settings->setMany(['security.log_failed' => false]);
        $before = ModerationLog::where('action', 'auth.failed')->count();
        $this->post(route('login'), ['username' => 'a.vetrova', 'password' => 'wrong'])->assertStatus(302);
        $this->assertSame($before, ModerationLog::where('action', 'auth.failed')->count());
    }

    public function test_integration_settings_are_saved_encrypted_and_test_mail_is_sent(): void
    {
        $this->actingAs($this->admin)->post(route('admin.settings.update', ['tab' => 'integrations']), [
            'integrations_ga_property_id' => '123456',
            'integrations_ga_measurement_id' => 'G-TEST123',
            'integrations_yandex_metrika_id' => '987654',
            'integrations_smtp_host' => 'smtp.example.com',
            'integrations_smtp_port' => 465,
            'integrations_smtp_username' => 'mailer@example.com',
            'integrations_smtp_password' => 'super-secret-password',
            'integrations_sender_email' => 'robot@driveit.site',
            'integrations_recaptcha_site_key' => 'site-key',
            'integrations_recaptcha_secret' => 'recaptcha-secret-value',
            'integrations_recaptcha_registration' => '1',
            'integrations_recaptcha_suspicious' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $settings = app(SettingsService::class);
        $this->assertSame('smtp.example.com', $settings->get('integrations.smtp_host'));
        $this->assertSame('super-secret-password', $settings->get('integrations.smtp_password'));
        $this->assertSame('recaptcha-secret-value', $settings->get('integrations.recaptcha_secret'));

        $raw = DB::table('settings')->where('key', 'integrations.smtp_password')->value('value');
        $this->assertNotSame('super-secret-password', $raw);
        $this->assertStringNotContainsString('super-secret-password', (string) $raw);

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.example.com', config('mail.mailers.smtp.host'));
        $this->assertSame('recaptcha-secret-value', config('recaptcha.private_key'));
        $this->assertSame('123456', config('analytics.property_id'));

        $html = $this->get(route('admin.settings.integrations'))->assertOk()->getContent();
        $this->assertStringNotContainsString('super-secret-password', $html);
        $this->assertStringNotContainsString('recaptcha-secret-value', $html);
        $this->assertStringContainsString('Подключено', $html);

        // Пустое поле секрета не затирает сохранённый секрет.
        $this->post(route('admin.settings.update', ['tab' => 'integrations']), [
            'integrations_ga_property_id' => '123456',
            'integrations_ga_measurement_id' => 'G-TEST123',
            'integrations_yandex_metrika_id' => '987654',
            'integrations_smtp_host' => 'smtp.example.com',
            'integrations_smtp_port' => 465,
            'integrations_smtp_username' => 'mailer@example.com',
            'integrations_smtp_password' => '',
            'integrations_sender_email' => 'robot@driveit.site',
            'integrations_recaptcha_site_key' => 'site-key',
            'integrations_recaptcha_secret' => '',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('super-secret-password', app(SettingsService::class)->get('integrations.smtp_password'));

        Mail::fake();
        $this->post(route('admin.settings.test-mail'), ['test_email' => 'admin@driveit.site'])
            ->assertRedirect()
            ->assertSessionHas('admin_status');

        $this->post(route('admin.settings.test-mail'), ['test_email' => 'not-an-email'])
            ->assertSessionHasErrors('test_email');
    }

    public function test_settings_forms_post_to_update_route_with_csrf(): void
    {
        $tabs = [
            'admin.settings' => 'general',
            'admin.settings.publications' => 'publications',
            'admin.settings.moderation' => 'moderation',
            'admin.settings.notifications' => 'notifications',
            'admin.settings.security' => 'security',
            'admin.settings.integrations' => 'integrations',
        ];

        foreach ($tabs as $route => $tab) {
            $this->actingAs($this->admin)->get(route($route))
                ->assertOk()
                ->assertSee('id="settings-form"', false)
                ->assertSee('action="' . route('admin.settings.update', ['tab' => $tab]) . '"', false)
                ->assertSee('name="_token"', false);
        }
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
