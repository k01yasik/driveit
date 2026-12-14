<?php

namespace Tests\Feature;

use App\Repositories\CachedSeoRepository;
use App\Repositories\SeoRepository;
use App\Services\SeoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Seo;

class SeoControllerTest extends TestCase
{
    use RefreshDatabase;

    private SeoService $seoService;

    public function setUp(): void
    {
        parent::setUp();

        $this->seo = Seo::class::factory()->count(3)->create();

        $this->seoService = new SeoService(new CachedSeoRepository(new SeoRepository()));
    }

    public function testGetAllData()
    {
        $result = $this->seoService->getAllData();

        // Справочник мета не пуст: строки новых маршрутов приезжают миграцией,
        // поэтому проверяем наличие своих строк, а не точное число.
        $routeNames = array_column($result, 'route_name');
        foreach ($this->seo as $row) {
            $this->assertContains($row->route_name, $routeNames);
        }
    }
}
