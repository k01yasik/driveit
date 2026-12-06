<?php

namespace Tests\Feature;

use App\Services\PostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_passes_plain_text_to_the_service_and_escapes_it_in_the_view(): void
    {
        (new \SeoTableSeeder())->run();
        $query = 'Масло & фильтры < 1000';

        $this->mock(PostService::class)
            ->shouldReceive('search')->once()->with($query)->andReturn([]);

        $this->get(route('search.index', ['search' => $query]))
            ->assertOk()
            ->assertViewHas('query', $query)
            ->assertSee($query);
    }

    public function test_search_rejects_empty_and_array_queries(): void
    {
        $this->mock(PostService::class)->shouldNotReceive('search');

        foreach ([[], ['search' => '   '], ['search' => ['масло']]] as $parameters) {
            $this->getJson(route('search.index', $parameters))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('search');
        }
    }
}
