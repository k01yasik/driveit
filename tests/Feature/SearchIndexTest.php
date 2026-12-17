<?php

namespace Tests\Feature;

use App\Category;
use App\Post;
use App\Repositories\Interfaces\PostRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Поисковый индекс TNTSearch: русская морфология, чистка HTML,
 * релевантность, видимость черновиков и пагинация выдачи.
 */
class SearchIndexTest extends TestCase
{
    use RefreshDatabase;

    private PostRepositoryInterface $repository;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'scout.driver' => 'tntsearch',
            'scout.tntsearch.storage' => Storage::fake('search-index')->path(''),
            // RefreshDatabase держит тест в транзакции: синхронизация «после коммита»
            // в ней не сработает, поэтому индексируем по сохранению.
            'scout.after_commit' => false,
        ]);

        $this->repository = app(PostRepositoryInterface::class);
    }

    private function createPost(string $name, string $body = '', array $attributes = []): Post
    {
        return Post::factory()->create(array_merge([
            'name' => $name,
            'body' => '<p>' . ($body !== '' ? $body : $name) . '</p>',
        ], $attributes));
    }

    /** @return list<int> */
    private function ids($paginator): array
    {
        return array_column($paginator->items(), 'id');
    }

    public function test_russian_words_are_matched_by_their_stems(): void
    {
        $winter = $this->createPost('Как подготовить автомобиль к зиме', 'Замените масло, проверьте аккумулятор и шины.');
        $bmw = $this->createPost('BMW E46: что проверить перед покупкой', 'Кузов, подвеска и охлаждение.');

        $this->assertSame([$winter->id], $this->ids($this->repository->search('зима', 10)));
        $this->assertSame([$winter->id], $this->ids($this->repository->search('масла', 10)));
        $this->assertSame([$bmw->id], $this->ids($this->repository->search('bmw', 10)));
        // опечатка: «аккумулятр» вместо «аккумулятор»
        $this->assertSame([$winter->id], $this->ids($this->repository->search('аккумулятр', 10)));
    }

    public function test_html_tags_do_not_pollute_the_index(): void
    {
        $post = $this->createPost('Замена ремня ГРМ', '<p class="lead"><strong>Важно:</strong> менять по регламенту.</p>');

        $this->assertSame([], $this->ids($this->repository->search('strong', 10)));
        $this->assertSame([], $this->ids($this->repository->search('lead', 10)));
        $this->assertSame([$post->id], $this->ids($this->repository->search('регламенту', 10)));
    }

    public function test_multi_word_query_ranks_posts_with_both_words_first(): void
    {
        $both = $this->createPost('Зимнее масло для двигателя', 'Масло нужно менять перед зимой.');
        $one = $this->createPost('Проверка масла', 'Как проверить уровень масла.');

        $ids = $this->ids($this->repository->search('зима масло', 10));

        $this->assertSame($both->id, $ids[0]);
        $this->assertContains($one->id, $ids);
    }

    public function test_only_published_posts_are_found(): void
    {
        $published = $this->createPost('Летняя резина: тест', 'Сравнение шин.');
        $this->createPost('Летняя резина: черновик', 'Черновик про шины.', ['is_published' => false, 'date_published' => null]);
        $this->createPost('Летняя резина: запланировано', 'Шины на будущее.', ['date_published' => now()->addDay()]);
        $this->createPost('Летняя резина: архив', 'Архивные шины.', ['archived_at' => now()]);

        $this->assertSame([$published->id], $this->ids($this->repository->search('резина', 10)));
        $this->assertSame([$published->slug], array_column($this->repository->searchSuggest('резина', 5)['items'], 'slug'));
    }

    public function test_prefix_of_the_last_word_finds_all_matching_posts(): void
    {
        $winter = $this->createPost('Как подготовить автомобиль к зиме', 'Замените масло, проверьте аккумулятор и шины.');
        $bmw = $this->createPost('BMW E46: что проверить перед покупкой', 'Кузов, подвеска и охлаждение.');
        $mazda = $this->createPost('Mazda MX-5: прогулка по Амстердаму', 'Неспешная поездка по городу на родстере.');

        // недописанное слово «прогу» раньше давало 0 результатов
        $this->assertSame([$mazda->id], $this->ids($this->repository->search('прогу', 10)));

        // короткий префикс находит все семейства слов, а не только самое короткое
        $ids = $this->ids($this->repository->search('пр', 10));
        sort($ids);
        $this->assertSame([$winter->id, $bmw->id, $mazda->id], $ids);

        // опечатки по-прежнему ловятся фаззи-поиском
        $this->assertSame([$winter->id], $this->ids($this->repository->search('аккумулятр', 10)));
    }

    public function test_suggest_finds_posts_by_a_partial_word(): void
    {
        $mazda = $this->createPost('Mazda MX-5: прогулка по Амстердаму');
        $this->createPost('Как подготовить автомобиль к зиме');

        $this->assertSame([$mazda->slug], array_column($this->repository->searchSuggest('прогу', 5)['items'], 'slug'));
    }

    public function test_search_results_are_paginated(): void
    {
        for ($number = 1; $number <= 12; $number++) {
            $this->createPost("Заметка про тонировку номер {$number}", 'Тонировка стёкол.');
        }

        $first = $this->repository->search('тонировка', 10, 1);
        $this->assertSame(12, $first->total());
        $this->assertCount(10, $first->items());
        $this->assertSame(10, $first->perPage());

        $second = $this->repository->search('тонировка', 10, 2);
        $this->assertSame(2, $second->currentPage());
        $this->assertCount(2, $second->items());
    }

    public function test_search_results_carry_card_data(): void
    {
        $category = Category::factory()->create([
            'name' => 'journal',
            'displayname' => 'Бортжурналы',
            'parent_id' => null,
            'has_child' => false,
        ]);
        $post = $this->createPost('Заметка о тормозах', 'Колодки и диски.');
        $post->categories()->attach($category);

        $card = $this->repository->search('тормозах', 10)->items()[0];

        $this->assertSame($post->id, $card['id']);
        $this->assertArrayHasKey('published_raw', $card);
        $this->assertArrayHasKey('rating_count', $card);
        $this->assertArrayHasKey('comments_count', $card);
        $this->assertSame('journal', $card['categories'][0]['name']);
        $this->assertArrayHasKey('user', $card);
    }

    public function test_suggest_returns_limited_posts_with_categories(): void
    {
        $category = Category::factory()->create([
            'name' => 'journal',
            'displayname' => 'Бортжурналы',
            'parent_id' => null,
            'has_child' => false,
        ]);

        for ($number = 1; $number <= 7; $number++) {
            $this->createPost("Зимняя резина {$number}", 'Шины.')->categories()->attach($category);
        }

        $result = $this->repository->searchSuggest('зима', 5);

        $this->assertSame(['items', 'total'], array_keys($result));
        $this->assertCount(5, $result['items']);
        $this->assertSame(7, $result['total']);
        $this->assertArrayHasKey('categories', $result['items'][0]);
    }
}
