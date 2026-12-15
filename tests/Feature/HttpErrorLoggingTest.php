<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Клиентские ошибки ответа (403/404/…) раньше не оставляли следов в логах:
 * Laravel намеренно не пишет такие исключения. Теперь они уходят в канал http.
 */
class HttpErrorLoggingTest extends TestCase
{
    use RefreshDatabase;

    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();

        $this->path = storage_path('logs/test-http.log');
        @unlink($this->path);
        config([
            'logging.channels.http.driver' => 'single',
            'logging.channels.http.path' => $this->path,
        ]);
    }

    protected function tearDown(): void
    {
        @unlink($this->path);

        parent::tearDown();
    }

    public function test_client_errors_are_written_to_the_http_channel(): void
    {
        $missing = '/no-such-page-' . Str::lower(Str::random(6));

        $this->get($missing)->assertNotFound();

        $log = file_get_contents($this->path);
        $this->assertStringContainsString('HTTP 404', $log);
        $this->assertStringContainsString($missing, $log);
    }

    public function test_a_forbidden_foreign_page_records_the_reason_and_the_user(): void
    {
        $owner = $this->user('owner');
        $stranger = $this->user('stranger');

        $this->actingAs($stranger)
            ->get(route('user.notifications', ['username' => $owner->username]))
            ->assertForbidden();

        $log = file_get_contents($this->path);
        $this->assertStringContainsString('HTTP 403', $log);
        $this->assertStringContainsString((string) $stranger->id, $log);
        $this->assertStringContainsString('You are not the owner of this profile', $log);
    }

    public function test_successful_responses_are_not_logged(): void
    {
        $this->get(route('page.home'))->assertOk();

        $this->assertFileDoesNotExist($this->path);
    }

    public function test_the_default_stack_keeps_both_stream_and_rotating_file(): void
    {
        $this->assertSame(['stderr', 'daily'], config('logging.channels.stack.channels'));
        $this->assertSame('warning', config('logging.channels.daily.level'));
        $this->assertSame(14, config('logging.channels.daily.days'));
        $this->assertSame(7, config('logging.channels.http.days'));
        $this->assertSame('info', config('logging.channels.http.level'));
    }

    private function user(string $username): User
    {
        $id = DB::table('users')->insertGetId([
            'username' => $username,
            'email' => $username . '@example.test',
            'email_verified_at' => now(),
        ]);
        DB::table('profiles')->insert([
            'user_id' => $id,
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
            'avatar' => '/avatar.png',
            'public' => true,
        ]);

        return User::findOrFail($id);
    }
}
