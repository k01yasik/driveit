<?php

namespace Tests\Feature;

use App\Category;
use App\Post;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Страницы рейтингов /best/* в rd-дизайне: шапка с крошками, пилюли периода,
 * rd-карточки, пустое состояние и пагинация по каноническим маршрутам.
 */
class BestPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
        $this->author = User::factory()->create();
        DB::table('profiles')->insert([
            'user_id' => $this->author->id,
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
            'avatar' => '/avatar.png',
            'public' => true,
        ]);
    }

    private function seededCategory(string $name): Category
    {
        return Category::where('name', $name)->firstOrFail();
    }

    private function makePost(string $name, array $attributes = [], ?string $category = 'journal'): Post
    {
        $post = Post::factory()->for($this->author)->create(array_merge([
            'name' => $name,
            'slug' => Str::slug($name) ?: 'post-' . uniqid(),
            'caption' => 'Анонс записи ' . $name,
            'views' => 100,
            'date_published' => now(),
            'updated_at' => now(),
        ], $attributes));

        if ($category !== null) {
            $post->categories()->attach($this->seededCategory($category));
        }

        return $post;
    }

    private function vote(Post $post): void
    {
        DB::table('ratings')->insert([
            'post_id' => $post->id,
            'user_id' => $this->author->id,
            'rating' => 1,
            'updated_at' => now(),
        ]);
    }

    private function comment(Post $post): void
    {
        DB::table('comments')->insert([
            'post_id' => $post->id,
            'user_id' => $this->author->id,
            'message' => 'Комментарий',
            'is_verified' => true,
            'level' => 0,
        ]);
    }

    public function test_ranking_pages_render_rd_design_without_legacy_markup(): void
    {
        $journal = $this->makePost('Зимняя подготовка', ['views' => 120]);
        $article = $this->makePost('Как выбрать шины', ['views' => 90], 'articles');
        $this->vote($journal);
        $this->vote($article);
        $this->comment($journal);

        $urls = [
            route('posts.rated'),
            route('posts.rated.period', 'week'),
            route('posts.views'),
            route('posts.comments'),
            route('best.comments.month'),
        ];

        foreach ($urls as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('rd-listing-page', false)
                ->assertSee('rd-footer', false)
                ->assertSee('rd-card--journal', false)
                ->assertSee('rd-card--article', false)
                ->assertSee('data-post-id="' . $journal->id . '"', false)
                ->assertSeeText('Главная')
                ->assertDontSee('breadcrumbs-home-link', false)
                ->assertDontSee('home-svg', false)
                ->assertDontSee('class="post"', false)
                ->assertDontSee('post-wrapper', false)
                ->assertDontSee('post-buttons-wrapper', false);
        }
    }

    public function test_period_navigation_uses_rd_pills_and_marks_active_period(): void
    {
        $this->makePost('Запись для периода');

        $week = $this->get(route('posts.rated.period', 'week'));
        $week->assertOk()
            ->assertSee('rd-best-periods', false)
            ->assertSee('aria-label="Период рейтинга"', false)
            ->assertSee('data-rating-leaderboard', false)
            ->assertSee(route('posts.rated'), false)
            ->assertSee(route('posts.rated.period', 'week'), false)
            ->assertSee(route('posts.rated.period', 'month'), false);

        $weekHtml = $week->getContent();
        $this->assertMatchesRegularExpression(
            '~<a[^>]*href="' . preg_quote(route('posts.rated.period', 'week'), '~') . '"[^>]*aria-current="page"~',
            $weekHtml
        );
        $this->assertDoesNotMatchRegularExpression(
            '~<a[^>]*href="' . preg_quote(route('posts.rated.period', 'month'), '~') . '"[^>]*aria-current="page"~',
            $weekHtml
        );

        $allTime = $this->get(route('posts.rated'));
        $allTime->assertOk()
            ->assertSee('rd-best-periods', false)
            ->assertDontSee('data-rating-leaderboard', false);

        $this->assertMatchesRegularExpression(
            '~<a[^>]*href="' . preg_quote(route('posts.rated'), '~') . '"[^>]*aria-current="page"~',
            $allTime->getContent()
        );
    }

    public function test_empty_period_shows_localized_message_in_rd_empty_state(): void
    {
        $this->assertSame('За этот период голосов пока нет', __('No votes in this period'));

        $this->get(route('posts.rated.period', 'week'))
            ->assertOk()
            ->assertSee('rd-listing-empty', false)
            ->assertSeeText(__('No votes in this period'));
    }

    public function test_ranking_pagination_uses_rd_markup_and_canonical_routes(): void
    {
        config(['pagination.postsPerPage' => 1]);

        foreach (['first', 'second', 'third'] as $slug) {
            $post = $this->makePost('Запись ' . $slug, ['slug' => $slug]);
            $this->vote($post);
        }

        $this->get(route('best.rated.paginate', 2))
            ->assertOk()
            ->assertSee('rd-pagination', false)
            ->assertSee('href="' . route('posts.rated') . '" rel="prev"', false)
            ->assertSee('href="' . route('best.rated.paginate', 3) . '" rel="next"', false);

        foreach ([route('posts.views'), route('posts.comments')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('rd-listing-page', false)
                ->assertSee('rd-pagination', false)
                ->assertSee('rd-card', false);
        }
    }

    public function test_legacy_main_layout_hero_and_ads_are_removed(): void
    {
        $this->assertFalse(view()->exists('layouts.main'));
        $this->assertFalse(view()->exists('components.hero'));
        $this->assertFalse(view()->exists('components.ads'));
    }
}
