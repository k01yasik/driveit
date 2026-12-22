<?php

namespace Tests\Feature;

use App\Services\SettingsService;
use App\Services\TwoFactorService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TwoFactorAuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $username = 'tester', string $password = 'secret-pass'): User
    {
        return User::factory()->create([
            'username' => $username,
            'email' => $username . '@example.com',
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ]);
    }

    private function enableTwoFactor(User $user): array
    {
        $service = app(TwoFactorService::class);
        $secret = $service->generateSecret();
        $service->storePendingSecret($user, $secret);
        $this->assertTrue($service->confirm($user, (new Google2FA())->getCurrentOtp($secret)));
        $codes = $service->regenerateRecoveryCodes($user);

        return [$secret, $codes];
    }

    public function test_user_can_enable_two_factor_via_settings_page(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user)->get(route('user.two-factor', ['username' => $user->username]))
            ->assertOk()
            ->assertSee('Настроить 2FA');

        $this->actingAs($user)->post(route('user.two-factor.setup', ['username' => $user->username]))
            ->assertRedirect(route('user.two-factor', ['username' => $user->username]));

        $secret = app(TwoFactorService::class)->pendingSecret($user->fresh());
        $this->assertNotNull($secret);

        $code = (new Google2FA())->getCurrentOtp($secret);
        $this->actingAs($user)->post(route('user.two-factor.confirm', ['username' => $user->username]), ['code' => $code])
            ->assertRedirect(route('user.two-factor', ['username' => $user->username]))
            ->assertSessionHas('two_factor_recovery_codes');

        $user->refresh();
        $this->assertNotNull($user->two_factor_confirmed_at);
        $this->assertSame($secret, Crypt::decryptString($user->two_factor_secret));
        $this->assertNotSame($secret, $user->two_factor_secret);
        $this->assertTrue(app(TwoFactorService::class)->isEnabled($user));
    }

    public function test_login_requires_second_factor_and_accepts_totp(): void
    {
        $user = $this->makeUser('totpuser');
        [$secret] = $this->enableTwoFactor($user);

        $this->post(route('login'), ['username' => 'totpuser', 'password' => 'secret-pass'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();

        $this->post(route('two-factor.challenge.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertGuest();

        $code = (new Google2FA())->getCurrentOtp($secret);
        $this->post(route('two-factor.challenge.verify'), ['code' => $code])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_recovery_code_is_single_use(): void
    {
        $user = $this->makeUser('backupuser');
        [, $codes] = $this->enableTwoFactor($user);

        $this->post(route('login'), ['username' => 'backupuser', 'password' => 'secret-pass'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->post(route('two-factor.challenge.verify'), ['code' => $codes[0]])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        auth()->logout();
        $this->post(route('login'), ['username' => 'backupuser', 'password' => 'secret-pass'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->post(route('two-factor.challenge.verify'), ['code' => $codes[0]])
            ->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_user_without_two_factor_logs_in_as_before(): void
    {
        $user = $this->makeUser('plainuser');

        $this->post(route('login'), ['username' => 'plainuser', 'password' => 'secret-pass'])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_role_requirement_setting_is_applied(): void
    {
        $settings = app(SettingsService::class);
        $service = app(TwoFactorService::class);

        $admin = $this->makeUser('roleadmin');
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $moderator = $this->makeUser('rolemoder');
        $moderator->assignRole(Role::findOrCreate('moderator', 'web'));
        $member = $this->makeUser('rolemember');

        $settings->setMany(['security.2fa_roles' => 'admins']);
        $this->assertTrue($service->requiredForRole($admin));
        $this->assertFalse($service->requiredForRole($moderator));
        $this->assertFalse($service->requiredForRole($member));

        $settings->setMany(['security.2fa_roles' => 'staff']);
        $this->assertTrue($service->requiredForRole($admin));
        $this->assertTrue($service->requiredForRole($moderator));
        $this->assertFalse($service->requiredForRole($member));

        $settings->setMany(['security.2fa_roles' => 'all']);
        $this->assertTrue($service->requiredForRole($member));
    }

    public function test_user_can_disable_two_factor(): void
    {
        $user = $this->makeUser('disableuser');
        [$secret] = $this->enableTwoFactor($user);

        $code = (new Google2FA())->getCurrentOtp($secret);
        $this->actingAs($user)->post(route('user.two-factor.disable', ['username' => $user->username]), ['code' => $code])
            ->assertRedirect(route('user.two-factor', ['username' => $user->username]));

        $this->assertFalse(app(TwoFactorService::class)->isEnabled($user->fresh()));
        $this->assertNull($user->fresh()->two_factor_secret);
    }
}
