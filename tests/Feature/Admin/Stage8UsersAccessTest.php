<?php

namespace Tests\Feature\Admin;

use App\ModerationLog;
use App\Report;
use App\Services\SessionsService;
use App\Services\SettingsService;
use App\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Stage8UsersAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'stage8.admin',
            'email' => 'stage8@example.com',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
        Role::findOrCreate('moderator', 'web');
        Role::findOrCreate('user', 'web');
    }

    public function test_moderator_can_open_moderation_sections_but_not_admin_only(): void
    {
        $moderator = User::factory()->create(['username' => 'stage8.moder', 'email' => 'moder@example.com', 'email_verified_at' => now()]);
        $moderator->assignRole('moderator');

        $this->actingAs($moderator)->get(route('admin.index'))->assertOk();
        $this->actingAs($moderator)->get(route('admin.posts'))->assertOk();
        $this->actingAs($moderator)->get(route('admin.comments'))->assertOk();
        $this->actingAs($moderator)->get(route('admin.reports'))->assertOk();
        $this->actingAs($moderator)->get(route('admin.journals'))->assertOk();
        $this->actingAs($moderator)->get(route('admin.moderation'))->assertOk();

        $this->actingAs($moderator)->get(route('admin.users'))->assertForbidden();
        $this->actingAs($moderator)->get(route('admin.settings'))->assertForbidden();
        $this->actingAs($moderator)->get(route('admin.seo'))->assertForbidden();
        $this->actingAs($moderator)->get(route('admin.logs'))->assertForbidden();
        $this->actingAs($moderator)->get(route('admin.sessions'))->assertForbidden();
    }

    public function test_ordinary_user_cannot_enter_admin(): void
    {
        $member = User::factory()->create(['username' => 'stage8.member', 'email' => 'member@example.com', 'email_verified_at' => now()]);

        $this->actingAs($member)->get(route('admin.index'))->assertForbidden();
    }

    public function test_report_assign_requires_staff_role(): void
    {
        $member = User::factory()->create(['username' => 'stage8.reporter', 'email' => 'rep@example.com', 'email_verified_at' => now()]);
        $moderator = User::factory()->create(['username' => 'stage8.mod2', 'email' => 'mod2@example.com', 'email_verified_at' => now()]);
        $moderator->assignRole('moderator');
        $report = Report::query()->create([
            'user_id' => $member->id,
            'reportable_type' => 'post',
            'reportable_id' => 1,
            'reason' => 'spam',
            'status' => Report::STATUS_NEW,
        ]);

        $this->actingAs($this->admin)->post(route('admin.reports.assign', ['report' => $report->id]), [
            'moderator_id' => $member->id,
        ])->assertSessionHasErrors('moderator_id');

        $this->actingAs($this->admin)->post(route('admin.reports.assign', ['report' => $report->id]), [
            'moderator_id' => $moderator->id,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($moderator->id, $report->fresh()->moderator_id);
    }

    public function test_admin_can_create_and_edit_user_with_role(): void
    {
        $this->actingAs($this->admin)->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('name="username"', false);

        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'username' => 'created.user',
            'email' => 'created@example.com',
            'password' => 'strong-pass-123',
            'role' => 'moderator',
            'email_verified' => '1',
        ])->assertRedirect(route('admin.users'));

        $user = User::query()->where('username', 'created.user')->firstOrFail();
        $this->assertTrue($user->hasRole('moderator'));
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('strong-pass-123', $user->password));
        $this->assertDatabaseHas('moderation_logs', ['action' => 'user.created', 'subject_id' => $user->id]);

        $this->actingAs($this->admin)->get(route('admin.user.edit', ['username' => $user->username]))
            ->assertOk()
            ->assertSee('created.user');

        $this->actingAs($this->admin)->put(route('admin.user.update', ['username' => $user->username]), [
            'username' => 'renamed.user',
            'email' => 'renamed@example.com',
            'role' => 'admin',
            'email_verified' => '1',
        ])->assertRedirect(route('admin.user.edit', ['username' => 'renamed.user']));

        $user->refresh();
        $this->assertSame('renamed.user', $user->username);
        $this->assertSame('renamed@example.com', $user->email);
        $this->assertTrue($user->hasRole('admin'));
    }

    public function test_admin_can_verify_resend_reset_and_delete_user(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'username' => 'mail.user',
            'email' => 'mail@example.com',
            'email_verified_at' => null,
        ]);

        $this->actingAs($this->admin)->post(route('admin.user.verify', ['username' => $user->username]))->assertRedirect();
        $this->assertNotNull($user->fresh()->email_verified_at);

        $unverified = User::factory()->create([
            'username' => 'unverified.user',
            'email' => 'unverified@example.com',
            'email_verified_at' => null,
        ]);
        $this->actingAs($this->admin)->post(route('admin.user.resend', ['username' => $unverified->username]))->assertRedirect();
        Notification::assertSentTo($unverified, VerifyEmail::class);

        $this->actingAs($this->admin)->post(route('admin.user.reset-password', ['username' => $user->username]))->assertRedirect();
        Notification::assertSentTo($user, ResetPassword::class);

        $this->actingAs($this->admin)->delete(route('admin.user.destroy', ['username' => $unverified->username]))
            ->assertRedirect(route('admin.users'));
        $this->assertDatabaseMissing('users', ['id' => $unverified->id]);
        $this->assertDatabaseHas('moderation_logs', ['action' => 'user.deleted', 'subject_id' => $unverified->id]);
    }

    public function test_admin_cannot_delete_self_or_last_admin(): void
    {
        $this->actingAs($this->admin)->delete(route('admin.user.destroy', ['username' => $this->admin->username]))
            ->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_sessions_page_lists_and_terminates_sessions(): void
    {
        $dir = sys_get_temp_dir() . '/driveit-sessions-' . uniqid();
        mkdir($dir, 0777, true);
        config(['session.files' => $dir]);

        $target = User::factory()->create(['username' => 'sess.user', 'email' => 'sess@example.com', 'email_verified_at' => now()]);
        $sid = 'session-file-abc123456';
        file_put_contents($dir . '/' . $sid, serialize(['login_web_abc' => $target->id, 'name' => 'test']));

        $this->actingAs($this->admin)->get(route('admin.sessions'))
            ->assertOk()
            ->assertSee('sess.user');

        $this->actingAs($this->admin)->delete(route('admin.sessions.destroy', ['session' => $sid]))
            ->assertRedirect(route('admin.sessions'));
        $this->assertFileDoesNotExist($dir . '/' . $sid);

        $sid2 = 'session-file-def123456';
        file_put_contents($dir . '/' . $sid2, serialize(['login_web_abc' => $target->id]));
        $this->actingAs($this->admin)->delete(route('admin.user.sessions.destroy', ['username' => $target->username]))
            ->assertRedirect();
        $this->assertFileDoesNotExist($dir . '/' . $sid2);

        @rmdir($dir);
    }

    public function test_logs_page_and_prune_command(): void
    {
        ModerationLog::query()->create([
            'moderator_id' => $this->admin->id,
            'action' => 'user.updated',
            'details' => ['email' => 'x@example.com'],
        ]);
        $old = ModerationLog::query()->create([
            'moderator_id' => $this->admin->id,
            'action' => 'user.old',
        ]);
        $old->forceFill(['created_at' => now()->subDays(120)])->save();

        $this->actingAs($this->admin)->get(route('admin.logs'))
            ->assertOk()
            ->assertSee('user.updated');

        app(SettingsService::class)->setMany(['security.log_retention' => 90]);
        $this->artisan('logs:prune')->assertSuccessful();
        $this->assertDatabaseMissing('moderation_logs', ['id' => $old->id]);
        $this->assertDatabaseHas('moderation_logs', ['action' => 'user.updated']);
    }
}
