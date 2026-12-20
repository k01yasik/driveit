<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Страницы ошибок 403 и 404 в rd-дизайне: новая шапка/подвал, карточка rd-error-page
 * вместо легаси-макета exception с hero-alter.
 */
class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_missing_page_renders_404_in_the_rd_design(): void
    {
        $this->get('/no-such-page-' . uniqid())
            ->assertNotFound()
            ->assertSee('rd-error-page', false)
            ->assertSee('rd-footer', false)
            ->assertSee('404', false)
            ->assertSee('Ошибка 404')
            ->assertSee('Страница, которую вы просматриваете, не существует.')
            ->assertSee(route('page.home'), false)
            ->assertDontSee('hero__content', false)
            ->assertDontSee('exception', false)
            ->assertDontSee('hero-alter', false);
    }

    public function test_an_expired_verification_link_renders_403_in_the_rd_design(): void
    {
        $owner = $this->user('owner');

        $this->actingAs($owner)
            ->get($this->signedVerifyUrl($owner, now()->subMinute()))
            ->assertForbidden()
            ->assertSee('rd-error-page', false)
            ->assertSee('rd-footer', false)
            ->assertSee('403', false)
            ->assertSee('Доступ к этой странице закрыт')
            ->assertSee('Обычно причина одна из трёх:')
            ->assertSee('страница принадлежит другому пользователю')
            ->assertSee('вы открыли ссылку из письма в браузере')
            ->assertSee('аккаунт заблокирован администратором')
            ->assertSee(route('verification.notice'), false)
            ->assertSee(route('page.home'), false)
            ->assertSee('Подтвердить почту')
            ->assertSee('На главную')
            ->assertDontSee('hero__content', false)
            ->assertDontSee('exception', false);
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
