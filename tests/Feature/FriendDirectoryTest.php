<?php

namespace Tests\Feature;

use App\Friend;
use App\Rip;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Страница «Поиск друзей» (каталог пользователей, маршрут users) в rd-дизайне:
 * поиск по имени/логину/городу, вкладки по статусу отношений, пагинация
 * и единые кнопки действий из x-rd.friend-action.
 */
class FriendDirectoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
    }

    private function member(string $username, array $profile = [], bool $public = true): User
    {
        $user = User::factory()->create([
            'username' => $username,
            'email_verified_at' => now(),
        ]);
        $user->profile()->create(array_merge([
            'avatar' => '/avatar.png',
            'public' => $public,
        ], $profile));

        return $user;
    }

    private function confirmedPair(User $first, User $second): void
    {
        Friend::create(['user_id' => $first->id, 'friend_id' => $second->id, 'owner' => true, 'confirmed' => true]);
        Friend::create(['user_id' => $second->id, 'friend_id' => $first->id, 'owner' => false, 'confirmed' => true]);
    }

    private function pendingFrom(User $sender, User $recipient): void
    {
        Friend::create(['user_id' => $sender->id, 'friend_id' => $recipient->id, 'owner' => true]);
        Friend::create(['user_id' => $recipient->id, 'friend_id' => $sender->id, 'owner' => false]);
    }

    public function test_directory_renders_rd_layout_with_search_tabs_and_person_cards(): void
    {
        $alice = $this->member('alice');
        $bob = $this->member('bob_garage', [
            'first_name' => 'Борис',
            'last_name' => 'Петров',
            'city' => 'Казань',
            'about' => 'Люблю дороги и горы',
        ]);
        $private = $this->member('hidden_driver', ['first_name' => 'Скрытый'], false);
        $banned = $this->member('banned_driver', ['first_name' => 'Забаненный']);
        Rip::create(['user_id' => $banned->id, 'rip_date' => now()->toDateString()]);

        $response = $this->actingAs($alice)->get(route('users', ['username' => 'alice']));

        $response->assertOk()
            ->assertSee('rd-friends-page', false)
            ->assertSee('Поиск друзей')
            ->assertSee('rd-friends-search', false)
            ->assertSee('name="q"', false)
            ->assertSee('data-directory-count="all">1</span>', false)
            ->assertSee('data-directory-count="friends">0</span>', false)
            ->assertSee('data-directory-count="requests">0</span>', false)
            ->assertSee('Борис Петров')
            ->assertSee('@bob_garage')
            ->assertSee('Казань')
            ->assertSee('Люблю дороги и горы')
            ->assertSee(route('user.profile', ['username' => 'bob_garage']), false)
            ->assertSee('Добавить в друзья')
            ->assertSee('data-friend-action="add"', false)
            ->assertSee('data-friend-url="'.route('users.store').'"', false)
            ->assertDontSee('@hidden_driver')
            ->assertDontSee('@banned_driver')
            ->assertViewHas('profiles', fn (array $profiles) => array_column($profiles, 'user_id') === [$bob->id]);

        // шаблон «Заявка отправлена» один на страницу, а не в каждой карточке
        $this->assertSame(1, substr_count($response->getContent(), 'id="friend-outgoing-template"'));
    }

    public function test_search_matches_name_login_and_city_and_escapes_wildcards(): void
    {
        $alice = $this->member('alice');
        $bob = $this->member('bob_garage', [
            'first_name' => 'Борис',
            'last_name' => 'Петров',
            'city' => 'Казань',
        ]);
        $carol = $this->member('carol_77', [
            'first_name' => 'Каролина',
            'last_name' => 'Соколова',
            'city' => 'Самара',
        ]);
        $dmitry = $this->member('dmitry', [
            'first_name' => 'Дмитрий',
            'last_name' => 'Орлов',
            'city' => 'Пермь',
        ]);

        $byName = $this->actingAs($alice)->get(route('users', ['username' => 'alice', 'q' => 'Борис']));
        $byName->assertOk()
            ->assertViewHas('profiles', fn (array $profiles) => array_column($profiles, 'user_id') === [$bob->id])
            ->assertSee('data-directory-count="all">1</span>', false)
            ->assertSee('tab=friends&amp;q=', false);

        $this->get(route('users', ['username' => 'alice', 'q' => 'Петров']))
            ->assertOk()
            ->assertViewHas('profiles', fn (array $profiles) => array_column($profiles, 'user_id') === [$bob->id]);

        $this->get(route('users', ['username' => 'alice', 'q' => 'Казань']))
            ->assertOk()
            ->assertViewHas('profiles', fn (array $profiles) => array_column($profiles, 'user_id') === [$bob->id]);

        // логин: латинский регистр не важен
        $this->get(route('users', ['username' => 'alice', 'q' => 'BOB_GARAGE']))
            ->assertOk()
            ->assertViewHas('profiles', fn (array $profiles) => array_column($profiles, 'user_id') === [$bob->id]);

        $this->get(route('users', ['username' => 'alice', 'q' => '  carol  ']))
            ->assertOk()
            ->assertViewHas('profiles', fn (array $profiles) => array_column($profiles, 'user_id') === [$carol->id]);

        // % — маска LIKE, но ищется буквально: ни у кого нет процента в имени/логине/городе
        $this->get(route('users', ['username' => 'alice', 'q' => '%']))
            ->assertOk()
            ->assertViewHas('profiles', fn (array $profiles) => $profiles === [])
            ->assertSee('Ничего не найдено')
            ->assertSee('Сбросить поиск');

        $this->get(route('users', ['username' => 'alice', 'q' => '%%']))
            ->assertOk()
            ->assertViewHas('profiles', fn (array $profiles) => $profiles === []);

        // _ — тоже буквально: находит только логины с подчёркиванием, а не любого пользователя
        $this->get(route('users', ['username' => 'alice', 'q' => '_']))
            ->assertOk()
            ->assertViewHas('profiles', fn (array $profiles) => array_column($profiles, 'user_id') === [$bob->id, $carol->id]);
    }

    public function test_tabs_filter_by_relationship_and_keep_the_query(): void
    {
        $alice = $this->member('alice');
        $bob = $this->member('bob', ['first_name' => 'Борис']);
        $carol = $this->member('carol', ['first_name' => 'Каролина']);
        $dave = $this->member('dave', ['first_name' => 'Дмитрий']);
        $erin = $this->member('erin', ['first_name' => 'Елена']);
        $this->confirmedPair($alice, $bob);
        $this->pendingFrom($alice, $carol);
        $this->pendingFrom($dave, $alice);

        $all = $this->actingAs($alice)->get(route('users', ['username' => 'alice']));
        $all->assertOk()
            ->assertViewHas('profiles', fn (array $profiles) => array_column($profiles, 'user_id') === [$bob->id, $carol->id, $dave->id, $erin->id])
            ->assertSee('data-directory-count="all">4</span>', false)
            ->assertSee('data-directory-count="friends">1</span>', false)
            ->assertSee('data-directory-count="requests">2</span>', false)
            ->assertSee('В друзьях')
            ->assertSee('Написать сообщение')
            ->assertSee('Заявка отправлена')
            ->assertSee('Принять заявку')
            ->assertSee('Все заявки')
            ->assertSee('Добавить в друзья');

        $friends = $this->get(route('users', ['username' => 'alice', 'tab' => 'friends']));
        $friends->assertOk()
            ->assertViewHas('profiles', fn (array $profiles) => array_column($profiles, 'user_id') === [$bob->id])
            ->assertViewHas('tab', 'friends')
            ->assertSee('@bob')
            ->assertDontSee('@carol')
            ->assertSee('В друзьях')
            ->assertDontSee('Принять заявку');

        $this->get(route('users', ['username' => 'alice', 'tab' => 'requests']))
            ->assertOk()
            ->assertViewHas('profiles', fn (array $profiles) => array_column($profiles, 'user_id') === [$carol->id, $dave->id])
            ->assertSee('@carol')
            ->assertSee('@dave')
            ->assertDontSee('@bob')
            ->assertSee('Заявка отправлена')
            ->assertSee('Принять заявку');

        // счётчики вкладок считаются по текущему запросу
        $this->get(route('users', ['username' => 'alice', 'tab' => 'requests', 'q' => 'Каролина']))
            ->assertOk()
            ->assertViewHas('profiles', fn (array $profiles) => array_column($profiles, 'user_id') === [$carol->id])
            ->assertSee('data-directory-count="all">1</span>', false)
            ->assertSee('data-directory-count="friends">0</span>', false)
            ->assertSee('data-directory-count="requests">1</span>', false);
    }

    public function test_directory_paginates_twenty_per_page_and_keeps_query_and_tab_in_links(): void
    {
        $alice = $this->member('alice');
        $ids = [];
        for ($i = 1; $i <= 22; $i++) {
            $ids[] = $this->member('driver'.$i, ['first_name' => 'Водитель '.$i])->id;
        }

        $first = $this->actingAs($alice)->get(route('users', ['username' => 'alice']));
        $first->assertOk()
            ->assertViewHas('profiles', fn (array $profiles) => count($profiles) === 20)
            ->assertViewHas('paginator', fn ($paginator) => $paginator->total() === 22 && $paginator->lastPage() === 2)
            ->assertSee('Далее');

        $this->get(route('users', ['username' => 'alice', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('profiles', fn (array $profiles) => array_column($profiles, 'user_id') === array_slice($ids, 20));

        // q и tab остаются в ссылках пагинации
        $this->get(route('users', ['username' => 'alice', 'q' => 'Водитель']))
            ->assertOk()
            ->assertViewHas('paginator', function ($paginator) {
                $url = $paginator->url(2);

                return str_contains($url, 'page=2') && str_contains($url, 'q=');
            });
    }

    public function test_directory_access_empty_states_and_search_reset(): void
    {
        $alice = $this->member('alice');
        $bob = $this->member('bob', ['first_name' => 'Борис']);

        $this->actingAs($bob)->get(route('users', ['username' => 'alice']))->assertForbidden();

        // нет совпадений по запросу
        $this->actingAs($alice)->get(route('users', ['username' => 'alice', 'q' => 'неттакого']))
            ->assertOk()
            ->assertSee('Ничего не найдено')
            ->assertSee('Сбросить поиск')
            ->assertSee(route('users', ['username' => 'alice']), false);

        // пустая вкладка при непустом каталоге
        $this->get(route('users', ['username' => 'alice', 'tab' => 'friends']))
            ->assertOk()
            ->assertSee('В этом разделе пока никого нет')
            ->assertSee('Показать всех')
            ->assertSee(route('users', ['username' => 'alice', 'tab' => 'all']), false);

        // каталог пуст целиком
        $bob->profile()->update(['public' => false]);
        $this->get(route('users', ['username' => 'alice']))
            ->assertOk()
            ->assertViewHas('profiles', [])
            ->assertSee('Пользователей пока нет');
    }
}
