<?php

namespace Tests\Feature;

use App\News;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Публичные страницы «О сайте», «Правила ресурса» и «Новости» в rd-дизайне.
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

    private function news(array $attributes = []): News
    {
        return News::factory()->create(array_merge([
            'title' => 'Новость дня',
            'description' => 'Краткое описание новости',
            'body' => "Первая строка\nВторая строка",
            'is_published' => true,
            'date_published' => now()->subMinute(),
            'user_id' => $this->author->id,
        ], $attributes));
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

    public function test_news_page_uses_rd_layout_and_shows_empty_state(): void
    {
        $this->get(route('news.index'))
            ->assertOk()
            ->assertSee('rd-footer', false)
            ->assertSee('rd-news-page', false)
            ->assertSeeText(__('News'))
            ->assertSeeText(__('No news yet'))
            ->assertDontSee('profile-block-content', false);
    }

    public function test_news_page_renders_published_news_card(): void
    {
        $this->news();

        $this->get(route('news.index'))
            ->assertOk()
            ->assertSee('rd-news-page', false)
            ->assertSee('rd-news-card', false)
            ->assertSeeText('Новость дня')
            ->assertSeeText('Краткое описание новости')
            ->assertSeeText('Первая строка')
            ->assertSeeText('Вторая строка')
            ->assertSee('<br', false)
            ->assertDontSee('profile-block-content', false);
    }

    public function test_news_page_paginates_with_rd_pagination(): void
    {
        for ($number = 1; $number <= 16; $number++) {
            $this->news([
                'title' => 'Новость ' . $number,
                'date_published' => now()->subMinutes($number),
            ]);
        }

        $this->get(route('news.index'))
            ->assertOk()
            ->assertSee('rd-pagination', false)
            ->assertSee('page=2', false);

        $this->get(route('news.index', ['page' => 2]))
            ->assertOk()
            ->assertSeeText('Новость 16');
    }
}
