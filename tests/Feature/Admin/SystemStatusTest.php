<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SystemStatusTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'system.admin',
            'email' => 'system@example.com',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
        Role::findOrCreate('moderator', 'web');
    }

    public function test_only_admin_can_open_system_status(): void
    {
        $moderator = User::factory()->create(['username' => 'system.moder', 'email' => 'sm@example.com', 'email_verified_at' => now()]);
        $moderator->assignRole('moderator');
        $member = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($member)->get(route('admin.system'))->assertForbidden();
        $this->actingAs($moderator)->get(route('admin.system'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.system'))->assertOk();
    }

    public function test_system_page_shows_environment_queue_scheduler_and_checks(): void
    {
        Cache::forever('system.scheduler_last_run', now()->toIso8601String());
        DB::table('failed_jobs')->insert([
            'uuid' => 'test-uuid',
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => '{}',
            'exception' => 'Test',
            'failed_at' => now(),
        ]);

        $this->actingAs($this->admin)->get(route('admin.system'))
            ->assertOk()
            ->assertSee('Очереди')
            ->assertSee('Планировщик')
            ->assertSee('Внешние сервисы')
            ->assertSee('Провалено (failed_jobs)')
            ->assertSee('1')
            ->assertSee('system:heartbeat');
    }

    public function test_heartbeat_command_and_integration_check_and_clear_failed(): void
    {
        Cache::forget('system.scheduler_last_run');
        $this->artisan('system:heartbeat')->assertSuccessful();
        $this->assertNotNull(Cache::get('system.scheduler_last_run'));

        $this->actingAs($this->admin)->post(route('admin.system.check'))
            ->assertRedirect(route('admin.system'))
            ->assertSessionHas('admin_status');

        $this->actingAs($this->admin)->get(route('admin.system'))
            ->assertOk()
            ->assertSee('Проверка внешних сервисов')
            ->assertSee('ga');

        DB::table('failed_jobs')->insert([
            'uuid' => 'uuid-2', 'connection' => 'redis', 'queue' => 'default',
            'payload' => '{}', 'exception' => 'Test', 'failed_at' => now(),
        ]);
        $this->actingAs($this->admin)->post(route('admin.system.clear-failed'))
            ->assertRedirect(route('admin.system'));
        $this->assertSame(0, DB::table('failed_jobs')->count());
    }
}
