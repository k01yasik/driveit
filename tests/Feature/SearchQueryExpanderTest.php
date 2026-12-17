<?php

namespace Tests\Feature;

use App\Post;
use App\Services\SearchQueryExpander;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Расширение последнего (недописанного) слова запроса по wordlist индекса:
 * «прогу» → термин индекса «прогулк», чтобы TNTSearch нашёл «прогулка».
 */
class SearchQueryExpanderTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_expand_replaces_the_last_word_with_all_matching_stems(): void
    {
        $this->useSearchIndex();
        Post::factory()->create(['name' => 'Как подготовить автомобиль к зиме', 'body' => '<p>Проверьте аккумулятор.</p>']);
        Post::factory()->create(['name' => 'Mazda MX-5: прогулка по Амстердаму', 'body' => '<p>Поездка на родстере.</p>']);

        $expander = app(SearchQueryExpander::class);

        $this->assertSame('прогулк', $expander->expand('прогу'));

        $multi = explode(' ', $expander->expand('зима прогу'));
        sort($multi);
        $this->assertSame(['зима', 'прогулк'], $multi);

        // опечатка без префиксных совпадений остаётся как есть — её ловит фаззи-поиск
        $this->assertSame('аккумулятр', $expander->expand('аккумулятр'));
    }

    public function test_expand_keeps_the_query_when_there_is_no_index(): void
    {
        config(['scout.tntsearch.storage' => Storage::fake('no-index')->path('')]);

        $expander = app(SearchQueryExpander::class);

        $this->assertSame('двигатель', $expander->expand('двигатель'));
        $this->assertSame('', $expander->expand('   '));
    }
}
