<?php

namespace Tests\Feature;

use App\Category;
use App\Message;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HeaderNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_navigation_is_complete_without_homepage_section_data(): void
    {
        $html = Blade::render('<x-rd.header />');

        foreach (['Главная', 'Бортжурналы', 'Маршруты', 'Посты', 'Калькуляторы'] as $label) {
            $this->assertSame(2, substr_count($html, $label));
        }
        $this->assertStringContainsString('href="' . route('calculators.index') . '"', $html);
        $this->assertStringContainsString('images/rd/navigation/calculator.svg', $html);
        $this->assertStringContainsString('images/rd/navigation/mobile-calculator.svg', $html);
        $this->assertStringContainsString('href="' . route('category.show', ['category' => 'journal']) . '"', $html);
        $this->assertStringContainsString('href="' . route('category.show', ['category' => 'routes']) . '"', $html);
        $this->assertStringContainsString('href="' . route('login') . '"', $html);
        $this->assertStringNotContainsString('rd-notifications__dot', $html);
    }

    public function test_category_navigation_highlights_the_current_section_in_both_menus(): void
    {
        Category::factory()->create(['name' => 'routes', 'displayname' => 'Маршруты', 'parent_id' => null, 'has_child' => false]);

        $response = $this->get(route('category.show', ['category' => 'routes']))->assertOk();
        preg_match('~<header class="rd-header">(.*?)</header>~s', $response->getContent(), $header);

        $this->assertSame(2, substr_count($header[1], 'aria-current="page"'));
        $this->assertSame(2, preg_match_all('~class="rd-nav__item is-active" href="[^"]+/category/routes"\s+aria-current="page"~', $header[1]));
        $this->assertStringNotContainsString('small-first-level', $response->getContent());
        $this->assertStringContainsString('rd-header__logo', $header[1]);
        $this->assertStringNotContainsString('web-rookie', $response->getContent());
    }

    public function test_calculators_item_exists_in_navigation_items(): void
    {
        $this->assertDatabaseHas('navigation_items', [
            'label' => 'Калькуляторы',
            'url' => '/calculators',
            'icon' => 'calculator',
            'is_visible' => true,
        ]);
    }

    public function test_calculators_page_highlights_the_section_in_both_menus(): void
    {
        $response = $this->get(route('calculators.index'))->assertOk();
        preg_match('~<header class="rd-header">(.*?)</header>~s', $response->getContent(), $header);

        $this->assertSame(2, preg_match_all('~class="rd-nav__item is-active" href="[^"]+/calculators"\s+aria-current="page"~', $header[1]));
        $this->assertSame(2, substr_count($header[1], 'aria-current="page"'));
    }

    public function test_mobile_and_desktop_search_submit_the_supported_query_parameter(): void
    {
        $this->app['request']->query->set('search', 'Toyota & Jeep');
        $html = Blade::render('<x-rd.header />');

        $this->assertSame(2, substr_count($html, 'action="' . route('search.index') . '"'));
        $this->assertSame(2, substr_count($html, 'name="search" type="search"'));
        $this->assertSame(2, substr_count($html, 'value="Toyota &amp; Jeep"'));
        $this->assertStringContainsString('rd-mobile-search-input', $html);
    }

    public function test_search_panel_has_no_static_example_suggestions(): void
    {
        $html = Blade::render('<x-rd.header />');

        $this->assertStringNotContainsString('data-rd-search-examples', $html);
        $this->assertStringNotContainsString('data-rd-search-example=', $html);
        $this->assertStringNotContainsString('search-winter-', $html);
        $this->assertStringNotContainsString('Зимний маршрут по Карелии', $html);
        $this->assertStringNotContainsString('Зима за рулём BMW E46', $html);
        // панель с результатами скрыта до ввода запроса — и на десктопе, и в мобильной панели
        $this->assertSame(2, substr_count($html, 'data-rd-search-results'));
        $this->assertSame(2, substr_count($html, 'hidden data-rd-search-results'));
    }

    public function test_unread_indicator_reflects_the_current_users_notifications(): void
    {
        $user = User::factory()->create();
        $sender = User::factory()->create();
        DB::table('profiles')->insert(['user_id' => $user->id, 'first_name' => 'Михаил', 'last_name' => 'Орлов', 'avatar' => '/svg/user.svg', 'public' => true]);
        $this->actingAs($user);
        Message::create(['user_id' => $user->id, 'friend_id' => $sender->id, 'text' => 'Outgoing', 'new' => true]);
        $this->assertStringNotContainsString('rd-notifications__dot', Blade::render('<x-rd.header />'));

        // Непрочитанное личное сообщение само колокольчик не подсвечивает: о новом
        // сообщении приходит отдельное уведомление (см. NotificationTest).
        $message = Message::create(['user_id' => $sender->id, 'friend_id' => $user->id, 'text' => 'Incoming', 'new' => true]);
        $this->assertStringNotContainsString('rd-notifications__dot', Blade::render('<x-rd.header />'));

        $user->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => \App\Notifications\PostCommentPublished::class,
            'data' => ['title' => 'Новый комментарий к записи', 'body' => 'Текст', 'url' => '/posts/example', 'icon' => 'comment', 'actor' => null],
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $html = Blade::render('<x-rd.header />');
        $this->assertStringContainsString('rd-notifications__dot', $html);
        $this->assertStringContainsString('Непрочитанных уведомлений: 1', $html);
        $this->assertStringContainsString('МО', $html);
        $this->assertStringContainsString('href="' . route('user.notifications', ['username' => $user->username]) . '"', $html);
        $this->assertStringContainsString('action="' . route('logout') . '"', $html);

        $user->notifications()->update(['read_at' => now()]);
        $this->assertStringNotContainsString('rd-notifications__dot', Blade::render('<x-rd.header />'));

        $message->update(['new' => false]);
        $this->assertStringNotContainsString('rd-notifications__dot', Blade::render('<x-rd.header />'));
    }
}
