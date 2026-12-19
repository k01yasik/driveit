<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Страницы входа, регистрации, сброса пароля и подтверждения почты в rd-дизайне:
 * единый каркас layouts.rd, rd-карточка, поля rd-field и rd-btn.
 * Контракты форм (имена полей, маршруты, соцвход, reCAPTCHA) сохранены.
 */
class AuthPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
    }

    private function unverified(string $username = 'driver'): User
    {
        return User::factory()->create([
            'username' => $username,
            'email' => $username . '@example.test',
            'email_verified_at' => null,
        ]);
    }

    public function test_login_page_uses_rd_layer_and_keeps_form_contract(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('rd-auth-page', false)
            ->assertSee('rd-auth-card', false)
            ->assertSee('rd-footer', false)
            ->assertSee('action="' . route('login') . '"', false)
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="remember"', false)
            ->assertSee(route('login.facebook'), false)
            ->assertSee(route('login.google'), false)
            ->assertSee(route('password.request'), false)
            ->assertSee(route('register'), false)
            ->assertDontSee('login-wrapper', false)
            ->assertDontSee('social-btn', false)
            ->assertDontSee('form-caption', false);
    }

    public function test_login_validation_errors_render_inside_rd_fields(): void
    {
        $this->unverified('driver');

        $this->followingRedirects()
            ->from(route('login'))
            ->post(route('login'), ['username' => 'driver', 'password' => 'wrong-password'])
            ->assertOk()
            ->assertSee('rd-field__error', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('value="driver"', false);
    }

    public function test_register_page_uses_rd_layer_and_keeps_fields_and_recaptcha(): void
    {
        config(['recaptcha.public_key' => 'test-site-key']);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('rd-auth-card', false)
            ->assertSee('rd-footer', false)
            ->assertSee('action="' . route('register') . '"', false)
            ->assertSee('name="username"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('name="recaptcha_token"', false)
            ->assertSee('name="action" value="registration"', false)
            ->assertSee('api.js?render=test-site-key', false)
            ->assertSee('reCAPTCHA')
            ->assertSee('Политика конфиденциальности')
            ->assertDontSee('This site is protected by reCAPTCHA')
            ->assertDontSee('login-wrapper', false)
            ->assertDontSee('social-btn', false);
    }

    public function test_register_page_omits_recaptcha_script_without_public_key(): void
    {
        config(['recaptcha.public_key' => '']);

        $this->get(route('register'))
            ->assertOk()
            ->assertDontSee('api.js?render', false)
            ->assertSee('name="recaptcha_token"', false);
    }

    public function test_password_request_page_renders_rd_form_and_status_message(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('rd-auth-card', false)
            ->assertSee('action="' . route('password.email') . '"', false)
            ->assertSee('name="email"', false)
            ->assertSee(route('login'), false)
            ->assertDontSee('login-wrapper', false);

        $this->withSession(['status' => 'Ссылка для сброса пароля отправлена'])
            ->get(route('password.request'))
            ->assertOk()
            ->assertSee('rd-auth-alert--success', false)
            ->assertSee('Ссылка для сброса пароля отправлена');
    }

    public function test_password_reset_page_renders_token_form_and_validation_error(): void
    {
        $url = route('password.reset', ['token' => 'tok123', 'email' => 'driver@example.test']);

        $this->get($url)
            ->assertOk()
            ->assertSee('rd-auth-card', false)
            ->assertSee('action="' . route('password.update') . '"', false)
            ->assertSee('name="token"', false)
            ->assertSee('value="tok123"', false)
            ->assertSee('value="driver@example.test"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertDontSee('login-wrapper', false);

        $this->followingRedirects()
            ->from($url)
            ->post(route('password.update'), [
                'token' => 'bad-token',
                'email' => 'driver@example.test',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertOk()
            ->assertSee('rd-field__error', false)
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_verification_notice_page_renders_rd_card_with_resend_and_foreign_state(): void
    {
        $user = $this->unverified('driver');

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('rd-auth-card', false)
            ->assertSee('rd-footer', false)
            ->assertSee('Подтвердите почту')
            ->assertSee($user->username)
            ->assertSee($user->email)
            ->assertSee(route('verification.resend'), false)
            ->assertSee('Подтверждение нужно для аккаунта')
            ->assertDontSee('Ссылка подтверждения выдана для другого аккаунта')
            ->assertDontSee('rd-btn--outline rd-auth-submit', false)
            ->assertDontSee('login-wrapper', false);

        $this->actingAs($user)
            ->withSession(['resent' => true])
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('rd-auth-alert--success', false)
            ->assertSee('Новая ссылка для подтверждения');

        $this->actingAs($user)
            ->withSession(['foreignVerificationLink' => true])
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('rd-auth-alert--error', false)
            ->assertSee('Ссылка подтверждения выдана для другого аккаунта')
            ->assertSee('rd-btn--outline rd-auth-submit', false)
            ->assertSee('Выйти');
    }

    public function test_legacy_auth_layouts_are_removed(): void
    {
        $this->assertFalse(view()->exists('layouts.empty'));
        $this->assertFalse(view()->exists('layouts.register'));
    }
}
