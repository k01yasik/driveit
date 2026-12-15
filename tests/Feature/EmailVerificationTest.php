<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Ссылка подтверждения привязана к аккаунту: гость уходит на логин, чужая сессия
 * получает объяснение вместо пустой 403, просроченная ссылка отдаёт 403.
 */
class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_verification_link_belongs_to_the_account_it_was_sent_to(): void
    {
        $owner = $this->user('owner');
        $stranger = $this->user('stranger');
        $url = $this->signedVerifyUrl($owner);

        // гость — на логин (в проде то же: 302 на /login)
        $this->get($url)->assertRedirect(route('login'));

        // чужая сессия — не пустая 403, а объяснение на странице подтверждения:
        // именно это видно, если открыть письмо в браузере с другим аккаунтом
        $this->actingAs($stranger)->get($url)
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('foreignVerificationLink', true);
        $this->assertNull($owner->fresh()->email_verified_at);

        // своя сессия подтверждает аккаунт
        $this->actingAs($owner)->get($url)->assertRedirect();
        $this->assertNotNull($owner->fresh()->email_verified_at);

        // повторный переход по той же ссылке уже подтверждённым — просто редирект
        $this->actingAs($owner)->get($url)->assertRedirect();
    }

    public function test_the_notice_page_explains_the_foreign_link_and_names_the_account(): void
    {
        (new \SeoTableSeeder())->run();
        $stranger = $this->user('stranger');

        // идём тем же путём, что и человек: ссылка из письма, затем страница подтверждения
        $this->actingAs($stranger)->get($this->signedVerifyUrl($this->user('owner')))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($stranger)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Ссылка подтверждения выдана для другого аккаунта')
            ->assertSee($stranger->username)
            ->assertSee($stranger->email)
            ->assertSee('Выйти');

        // без подсказки видно, для какого аккаунта ждём подтверждение
        $this->actingAs($stranger)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertDontSee('Ссылка подтверждения выдана для другого аккаунта')
            ->assertSee('Подтверждение нужно для аккаунта');
    }

    public function test_the_foreign_link_answered_as_json_gives_a_readable_error(): void
    {
        $owner = $this->user('owner');
        $stranger = $this->user('stranger');

        $this->actingAs($stranger)->getJson($this->signedVerifyUrl($owner))
            ->assertForbidden()
            ->assertJsonPath('message', 'Ссылка подтверждения выдана для другого аккаунта.');
        $this->assertNull($owner->fresh()->email_verified_at);
    }

    public function test_an_expired_or_tampered_link_is_rejected_with_an_explained_page(): void
    {
        $owner = $this->user('owner');

        $this->actingAs($owner)
            ->get($this->signedVerifyUrl($owner, now()->subMinute()))
            ->assertForbidden()
            ->assertSee('Доступ к этой странице закрыт');
        $this->assertNull($owner->fresh()->email_verified_at);

        $this->actingAs($owner)
            ->get($this->signedVerifyUrl($owner) . 'x')
            ->assertForbidden();
        $this->assertNull($owner->fresh()->email_verified_at);
    }

    private function user(string $username): User
    {
        $id = DB::table('users')->insertGetId([
            'username' => $username,
            'email' => $username . '@example.test',
            'email_verified_at' => null,
        ]);

        return User::findOrFail($id);
    }

    private function signedVerifyUrl(User $user, $expiration = null): string
    {
        return URL::temporarySignedRoute('verification.verify', $expiration ?? now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
    }
}
