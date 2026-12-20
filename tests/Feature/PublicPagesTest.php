<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Публичные страницы «О сайте» и «Правила ресурса» в rd-дизайне.
 */
class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
        $this->author = User::factory()->create();
    }

    public function test_about_page_uses_rd_layout_with_fixed_text_and_link(): void
    {
        $this->get(route('page.about'))
            ->assertOk()
            ->assertSee('rd-footer', false)
            ->assertSee('rd-static-page', false)
            ->assertSeeText('О сайте')
            ->assertSee('Зарегистрировавшись')
            ->assertSee('возможны')
            ->assertSee('driveit.site')
            ->assertSee('href="' . route('page.home') . '">driveit.site</a>', false)
            ->assertSee(route('register'), false)
            ->assertDontSee('driveitwith.me')
            ->assertDontSee('Зарегистрировавщись')
            ->assertDontSee('возомжны')
            ->assertDontSee('main-card', false)
            ->assertDontSee('header-text', false)
            ->assertDontSee('Уроки по веб');
    }

    public function test_rules_page_uses_rd_layout_and_keeps_all_rules(): void
    {
        $this->get(route('page.rules'))
            ->assertOk()
            ->assertSee('rd-footer', false)
            ->assertSee('rd-static-page', false)
            ->assertSeeText('Правила ресурса')
            ->assertSeeText('Запрещено в любой форме рекламировать другие ресурсы сети.')
            ->assertSeeText('Комментарии к статьям должны быть содержательными и относиться к теме статьи.')
            ->assertSeeText('При общении в комментариях необходимо соблюдать правила русского языка.')
            ->assertSeeText('Нельзя ни в какой мере оскорблять других пользователей ресурса.')
            ->assertSeeText('Запрещены любые рассуждения о политике.')
            ->assertSeeText('Все комментарии модерируются.')
            ->assertSeeText('то он будет удален администрацией.')
            ->assertDontSee('main-card', false)
            ->assertDontSee('header-text', false);
    }



}