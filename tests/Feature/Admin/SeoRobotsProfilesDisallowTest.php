<?php

namespace Tests\Feature\Admin;

use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Профили пользователей (/user/{username} и подстраницы) не должны индексироваться:
 * robots.txt обязан содержать «Disallow: /user/» — в дефолтной настройке
 * seo.robots_txt, в фолбэке команды seo:write-robots и в отслеживаемом public/robots.txt.
 */
class SeoRobotsProfilesDisallowTest extends TestCase
{
    use RefreshDatabase;

    private string $originalRobots;

    protected function setUp(): void
    {
        parent::setUp();
        (new \SeoTableSeeder())->run();
        $this->originalRobots = is_file(public_path('robots.txt')) ? (string) file_get_contents(public_path('robots.txt')) : '';
    }

    protected function tearDown(): void
    {
        if ($this->originalRobots !== '') {
            @file_put_contents(public_path('robots.txt'), $this->originalRobots);
        }
        parent::tearDown();
    }

    public function test_default_robots_setting_disallows_user_profiles(): void
    {
        $defaults = SettingsService::defaults();

        $this->assertStringContainsString(
            "Disallow: /user/",
            (string) $defaults['seo.robots_txt'],
            'Дефолтный seo.robots_txt должен запрещать обход /user/'
        );
    }

    public function test_tracked_public_robots_disallows_user_profiles(): void
    {
        $content = (string) file_get_contents(dirname(__DIR__, 3) . '/public/robots.txt');

        $this->assertStringContainsString("Disallow: /user/", $content, 'public/robots.txt должен запрещать обход /user/');
    }

    public function test_write_robots_command_fallback_disallows_user_profiles(): void
    {
        app(SettingsService::class)->setMany(['seo.robots_txt' => '']);

        $this->artisan('seo:write-robots')->assertSuccessful();

        $this->assertStringContainsString(
            "Disallow: /user/",
            (string) file_get_contents(public_path('robots.txt')),
            'Фолбэк seo:write-robots должен запрещать обход /user/'
        );
    }
}
