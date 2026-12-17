<?php

namespace Tests\Feature;

use App\Category;
use App\Post;
use App\Services\PostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Страница поиска /search: валидация запроса, выдача в rd-дизайне,
 * пустое состояние, пагинация и JSON-подсказки для шапки.
 */
class SearchControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
    }

    private function useSearchIndex(): void
    {
        config([
            'scout.driver' => 'tntsearch',
            'scout.tntsearch.storage' => Storage::fake('search-index')->path(''),
            // RefreshDatabase держит тест в транзакции: синхронизация «после коммита»
            // в ней не сработает, поэтому индексируем по сохранению.
            'scout.after_commit' => false,
        ]);
    }

    private function createPost(string $name, array $attributes = [], ?Category $category = null): Post
    {
        $post = Post::factory()->create(array_merge([
            'name' => $name,
            'body' => '<p>' . $name . '</p>',
        ], $attributes));

        if ($category !== null) {
            $post->categories()->attach($category);
        }

        return $post;
    }

    private function journalCategory(): Category
    {
        return Category::factory()->create([
            'name' => 'journal',
            'displayname' => 'Бортжурналы',
            'parent_id' => null,
            'has_child' => false,
        ]);
    }

    public function test_search_passes_plain_text_to_the_service_and_escapes_it_in_the_view(): void
    {
        $query = 'Масло & фильтры < 1000';

        $this->mock(PostService::class)
            ->shouldReceive('search')->once()->with($query, 10, 1)
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));

        $this->get(route('search.index', ['search' => $query]))
            ->assertOk()
            ->assertViewHas('query', $query)
            ->assertSee('Масло &amp; фильтры &lt; 1000', false)
            ->assertDontSee($query, false);
    }

    public function test_search_rejects_empty_short_array_and_overlong_queries(): void
    {
        $this->mock(PostService::class)->shouldNotReceive('search');

        foreach ([[], ['search' => ''], ['search' => '   '], ['search' => 'а'], ['search' => ['масло']], ['search' => str_repeat('a', 101)]] as $parameters) {
            $this->getJson(route('search.index', $parameters))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('search');
        }
    }

    public function test_search_rejects_invalid_page_numbers(): void
    {
        $this->mock(PostService::class)->shouldNotReceive('search');

        foreach ([0, -1, 'abc'] as $page) {
            $this->getJson(route('search.index', ['search' => 'масло', 'page' => $page]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('page');
        }
    }

    public function test_search_page_lists_found_posts_in_the_new_design(): void
    {
        $this->useSearchIndex();
        $category = $this->journalCategory();
        $post = $this->createPost('Как подготовить автомобиль к зиме', [
            'caption' => '<p>Что проверить до первых заморозков: шины и аккумулятор.</p>',
        ], $category);
        $this->createPost('Mazda MX-5: прогулка по Амстердаму', [], $category);

        $this->get(route('search.index', ['search' => 'зима']))
            ->assertOk()
            ->assertViewHas('query', 'зима')
            ->assertSee('rd-search-page', false)
            ->assertSee('rd-card--journal', false)
            ->assertSee('Как подготовить автомобиль к <mark>зиме</mark>', false)
            ->assertSee('По запросу «зима» найдено: 1', false)
            ->assertSee('rd-search-back', false)
            ->assertSee('data-rd-back', false)
            ->assertSee('Назад', false)
            ->assertSee(route('posts.show', ['slug' => $post->slug]), false)
            ->assertSee('<meta name="robots" content="noindex,follow">', false)
            ->assertSee('<title>Результаты поиска — «зима»</title>', false)
            ->assertDontSee('Mazda MX-5', false)
            ->assertDontSee('all-posts', false);
    }

    public function test_search_page_shows_empty_state_when_nothing_matches(): void
    {
        $this->useSearchIndex();
        $this->createPost('BMW E46: что проверить перед покупкой');

        $this->get(route('search.index', ['search' => 'двигатель']))
            ->assertOk()
            ->assertSee('По запросу «двигатель» ничего не найдено', false)
            ->assertSee('rd-search-empty', false)
            ->assertSee(route('page.home'), false);
    }

    public function test_search_page_paginates_results_and_keeps_the_query_in_links(): void
    {
        $this->useSearchIndex();

        for ($number = 1; $number <= 12; $number++) {
            $this->createPost("Дорожная заметка номер {$number} о масле");
        }

        $this->get(route('search.index', ['search' => 'масло']))
            ->assertOk()
            ->assertViewHas('searches', fn ($searches) => $searches->total() === 12
                && $searches->count() === 10
                && $searches->perPage() === 10)
            ->assertSee('page=2', false)
            ->assertSee('search=' . urlencode('масло'), false);

        $this->get(route('search.index', ['search' => 'масло', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('searches', fn ($searches) => $searches->currentPage() === 2 && $searches->count() === 2);

        $this->get(route('search.index', ['search' => 'масло', 'page' => 3]))->assertNotFound();
    }

    public function test_suggest_returns_limited_published_matches_with_total(): void
    {
        $this->useSearchIndex();
        $category = $this->journalCategory();

        for ($number = 1; $number <= 7; $number++) {
            $this->createPost("Зимняя заметка {$number}", ['image_path' => "/img/{$number}.jpg"], $category);
        }
        $this->createPost('Зимний черновик', ['is_published' => false, 'date_published' => null], $category);
        $this->createPost('Зимний архив', ['archived_at' => now()], $category);
        $this->createPost('Зимнее расписание', ['date_published' => now()->addDay()], $category);

        $response = $this->getJson(route('search.suggest', ['search' => 'зима']))
            ->assertOk();

        $items = $response->json('items');

        // по умолчанию в карточке 3 записи, всего найдено 7 — значит, нужна ссылка «Все результаты»
        $this->assertSame(['items', 'total'], array_keys($response->json()));
        $this->assertSame(7, $response->json('total'));
        $this->assertCount(3, $items);
        $this->assertSame(['id', 'name', 'url', 'type', 'image'], array_keys($items[0]));
        $this->assertStringStartsWith('Зимняя заметка', $items[0]['name']);
        $this->assertSame('Бортжурнал', $items[0]['type']);
        $this->assertMatchesRegularExpression('/^\/img\/\d+\.jpg$/', $items[0]['image']);
        $this->assertStringStartsWith(url('/posts/'), $items[0]['url']);

        $names = array_column($items, 'name');
        foreach (['Зимний черновик', 'Зимний архив', 'Зимнее расписание'] as $hidden) {
            $this->assertNotContains($hidden, $names);
        }
    }

    public function test_suggest_limit_is_configurable(): void
    {
        $this->useSearchIndex();
        config(['search.suggest_limit' => 2]);

        for ($number = 1; $number <= 5; $number++) {
            $this->createPost("Зимняя заметка {$number}");
        }

        $response = $this->getJson(route('search.suggest', ['search' => 'зима']))->assertOk();

        $this->assertCount(2, $response->json('items'));
        $this->assertSame(5, $response->json('total'));
    }

    public function test_suggest_total_matches_items_when_every_match_fits_the_card(): void
    {
        $this->useSearchIndex();
        $this->createPost('Зимняя заметка');
        $this->createPost('Летняя заметка');

        $response = $this->getJson(route('search.suggest', ['search' => 'зима']))->assertOk();

        $this->assertCount(1, $response->json('items'));
        $this->assertSame(1, $response->json('total'));
    }

    public function test_suggest_returns_no_items_for_short_or_invalid_queries(): void
    {
        $this->mock(PostService::class)->shouldNotReceive('searchSuggest');

        $this->getJson(route('search.suggest'))->assertOk()->assertExactJson(['items' => [], 'total' => 0]);

        foreach (['', '   ', 'а', '  а  ', ['масло'], str_repeat('a', 101)] as $query) {
            $this->getJson(route('search.suggest', ['search' => $query]))
                ->assertOk()
                ->assertExactJson(['items' => [], 'total' => 0]);
        }
    }
}
