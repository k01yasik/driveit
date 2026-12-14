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

        foreach (['Главная', 'Бортжурналы', 'Маршруты', 'Посты'] as $label) {
            $this->assertSame(2, substr_count($html, $label));
        }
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

    public function test_mobile_and_desktop_search_submit_the_supported_query_parameter(): void
    {
        $this->app['request']->query->set('search', 'Toyota & Jeep');
        $html = Blade::render('<x-rd.header />');

        $this->assertSame(2, substr_count($html, 'action="' . route('search.index') . '"'));
        $this->assertSame(2, substr_count($html, 'name="search" type="search"'));
        $this->assertSame(2, substr_count($html, 'value="Toyota &amp; Jeep"'));
        $this->assertStringContainsString('rd-mobile-search-input', $html);
    }

    public function test_unread_indicator_only_reflects_the_current_users_incoming_messages(): void
    {
        $user = User::factory()->create();
        $sender = User::factory()->create();
        DB::table('profiles')->insert(['user_id' => $user->id, 'first_name' => 'Михаил', 'last_name' => 'Орлов', 'avatar' => '/svg/user.svg', 'public' => true]);
        $this->actingAs($user);
        Message::create(['user_id' => $user->id, 'friend_id' => $sender->id, 'text' => 'Outgoing', 'new' => true]);
        $this->assertStringNotContainsString('rd-notifications__dot', Blade::render('<x-rd.header />'));

        $message = Message::create(['user_id' => $sender->id, 'friend_id' => $user->id, 'text' => 'Incoming', 'new' => true]);
        $html = Blade::render('<x-rd.header />');
        $this->assertStringContainsString('rd-notifications__dot', $html);
        $this->assertStringContainsString('Непрочитанных сообщений: 1', $html);
        $this->assertStringContainsString('МО', $html);
        $this->assertStringContainsString('href="' . route('user.messages', ['username' => $user->username]) . '"', $html);
        $this->assertStringContainsString('action="' . route('logout') . '"', $html);

        $message->update(['new' => false]);
        $this->assertStringNotContainsString('rd-notifications__dot', Blade::render('<x-rd.header />'));
    }
}
