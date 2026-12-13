<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Таблица стилей Google Fonts не должна блокировать отрисовку: недоступный
 * fonts.googleapis.com держал <head> блокирующим — пользователь видел пустой
 * белый экран до таймаута (на перезагрузке запрос уже падал мгновенно).
 */
class NonBlockingFontsTest extends TestCase
{
    use RefreshDatabase;

    private const FONT_URL = 'https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap';

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();

        $author = User::factory()->create();
        DB::table('profiles')->insert(['user_id' => $author->id, 'avatar' => '/avatar.png', 'public' => true]);
    }

    public function test_home_page_loads_the_font_stylesheet_without_blocking_the_render(): void
    {
        $response = $this->get(route('page.home'))->assertOk();
        $content = $response->getContent();

        $response->assertSee(
            '<link rel="stylesheet" href="' . self::FONT_URL . '" media="print" onload="this.media=\'all\'">',
            false
        );

        // Немаркированный <link> (тот, что блокирует рендер) допустим только внутри
        // <noscript>: там JS нет и другого способа применить шрифт не существует.
        $bare = '<link rel="stylesheet" href="' . self::FONT_URL . '">';

        $this->assertSame(1, substr_count($content, $bare), 'Немаркированный <link> шрифта должен остаться только один — в <noscript>.');
        $this->assertStringContainsString('<noscript>' . $bare . '</noscript>', $content);
    }
}
