<?php

namespace Tests\Feature;

use App\Friend;
use App\Services\Interfaces\FriendServiceInterface;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Страницы «Заявки в друзья» и «Друзья» в rd-дизайне: вкладки со счётчиками,
 * карточки с именем, логином, городом и аватаром, пагинация и мгновенные действия.
 */
class FriendPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
    }

    private function member(string $username, array $profile = []): User
    {
        $user = User::factory()->create([
            'username' => $username,
            'email_verified_at' => now(),
        ]);
        $user->profile()->create(array_merge([
            'avatar' => '/avatar.png',
            'public' => true,
        ], $profile));

        return $user;
    }

    private function pendingFrom(User $sender, User $recipient): void
    {
        Friend::create(['user_id' => $sender->id, 'friend_id' => $recipient->id, 'owner' => true]);
        Friend::create(['user_id' => $recipient->id, 'friend_id' => $sender->id, 'owner' => false]);
    }

    private function confirmedPair(User $first, User $second): void
    {
        Friend::create(['user_id' => $first->id, 'friend_id' => $second->id, 'owner' => true, 'confirmed' => true]);
        Friend::create(['user_id' => $second->id, 'friend_id' => $first->id, 'owner' => false, 'confirmed' => true]);
    }

    public function test_requests_page_renders_rd_tabs_with_counters_and_person_details(): void
    {
        $bob = $this->member('bob', ['first_name' => 'Борис', 'last_name' => 'Петров', 'city' => 'Казань']);
        $alice = $this->member('alice', ['first_name' => 'Алиса', 'last_name' => 'Иванова', 'city' => 'Москва']);
        $charlie = $this->member('charlie', ['first_name' => 'Чарли']);
        $dave = $this->member('dave', ['first_name' => 'Дейв']);
        $this->pendingFrom($alice, $bob);
        $this->pendingFrom($charlie, $bob);
        $this->pendingFrom($bob, $dave);

        $response = $this->actingAs($bob)->get(route('user.requests', ['username' => 'bob']));

        $response->assertOk()
            ->assertSee('rd-friends-page', false)
            ->assertSee('Заявки в друзья')
            ->assertSee('Входящие')
            ->assertSee('Исходящие')
            ->assertSee('data-friend-count="incoming">2</span>', false)
            ->assertSee('data-friend-count="outgoing">1</span>', false)
            ->assertSee('Алиса Иванова')
            ->assertSee('@alice')
            ->assertSee('Москва')
            ->assertSee('/avatar.png', false)
            ->assertSee(route('user.profile', ['username' => 'alice']), false)
            ->assertSee('Принять')
            ->assertSee('Отклонить')
            ->assertSee('data-friend-action-form', false)
            ->assertDontSee('@dave')
            ->assertViewHas('tab', 'incoming');

        $this->get(route('user.requests', ['username' => 'bob', 'tab' => 'outgoing']))
            ->assertOk()
            ->assertViewHas('tab', 'outgoing')
            ->assertSee('@dave')
            ->assertSee('Отменить заявку')
            ->assertDontSee('@alice');
    }

    public function test_requests_page_opens_outgoing_tab_by_default_when_incoming_is_empty(): void
    {
        $alice = $this->member('alice');
        $bob = $this->member('bob');
        $this->pendingFrom($alice, $bob);

        $this->actingAs($alice)->get(route('user.requests', ['username' => 'alice']))
            ->assertOk()
            ->assertViewHas('tab', 'outgoing')
            ->assertSee('@bob')
            ->assertSee('Отменить заявку');
    }

    public function test_requests_page_shows_empty_state_with_catalog_link(): void
    {
        $alice = $this->member('alice');

        $this->actingAs($alice)->get(route('user.requests', ['username' => 'alice']))
            ->assertOk()
            ->assertViewHas('tab', 'incoming')
            ->assertSee('Входящих заявок нет')
            ->assertSee('data-friend-empty-state', false)
            ->assertSee('data-friend-empty', false)
            ->assertSee(route('users', ['username' => 'alice']), false);
    }

    public function test_requests_page_paginates_twenty_per_page_and_keeps_the_tab_in_links(): void
    {
        $owner = $this->member('owner');
        for ($i = 1; $i <= 22; $i++) {
            $sender = $this->member('sender'.$i, ['first_name' => 'Отправитель '.$i]);
            $this->pendingFrom($sender, $owner);
        }
        $receiver = $this->member('receiver');
        for ($i = 1; $i <= 21; $i++) {
            $target = $this->member('target'.$i, ['first_name' => 'Получатель '.$i]);
            $this->pendingFrom($owner, $target);
        }

        $this->actingAs($owner)->get(route('user.requests', ['username' => 'owner']))
            ->assertOk()
            ->assertViewHas('friendRequests', fn ($requests) => $requests->total() === 22
                && $requests->count() === 20
                && $requests->lastPage() === 2)
            ->assertSee('data-friend-count="incoming">22</span>', false)
            ->assertSee('data-friend-count="outgoing">21</span>', false)
            ->assertSee('Далее');

        $this->get(route('user.requests', ['username' => 'owner', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('friendRequests', fn ($requests) => $requests->count() === 2);

        $this->get(route('user.requests', ['username' => 'owner', 'tab' => 'outgoing']))
            ->assertOk()
            ->assertSee('tab=outgoing&amp;page=2', false);
    }

    public function test_requests_actions_answer_json_without_content_and_keep_redirects_for_plain_forms(): void
    {
        $alice = $this->member('alice');
        $bob = $this->member('bob');
        $charlie = $this->member('charlie');
        $dave = $this->member('dave');
        $friends = app(FriendServiceInterface::class);
        $this->pendingFrom($alice, $bob);
        $this->pendingFrom($bob, $charlie);
        $this->pendingFrom($dave, $bob);

        $this->actingAs($bob)->postJson(route('user.requests.confirmation'), ['id' => $alice->id])
            ->assertNoContent();
        $this->assertTrue($friends->areFriends($alice->id, $bob->id));

        $this->deleteJson(route('user.requests.destroy', ['username' => 'bob', 'id' => $charlie->id]), ['outgoing' => 1])
            ->assertNoContent();
        $this->assertSame('none', $friends->relationship($bob->id, $charlie->id));

        $this->deleteJson(route('user.requests.destroy', ['username' => 'bob', 'id' => $dave->id]), ['outgoing' => 0])
            ->assertNoContent();
        $this->assertSame('none', $friends->relationship($dave->id, $bob->id));

        $this->pendingFrom($dave, $bob);
        $this->delete(route('user.requests.destroy', ['username' => 'bob', 'id' => $dave->id]), ['outgoing' => 0])
            ->assertRedirect(route('user.requests', ['username' => 'bob']));

        $this->deleteJson(route('user.friends.destroy', ['username' => 'bob', 'id' => $alice->id]))
            ->assertNoContent();
        $this->assertFalse($friends->areFriends($alice->id, $bob->id));
    }

    public function test_friends_page_renders_rd_cards_and_owner_actions_only_for_the_owner(): void
    {
        $alice = $this->member('alice', ['first_name' => 'Алиса', 'last_name' => 'Иванова', 'city' => 'Москва']);
        $bob = $this->member('bob', ['first_name' => 'Борис', 'last_name' => 'Петров', 'city' => 'Казань']);
        $this->confirmedPair($alice, $bob);

        $this->actingAs($alice)->get(route('user.friends', ['username' => 'alice']))
            ->assertOk()
            ->assertSee('rd-friends-page', false)
            ->assertSee('Борис Петров')
            ->assertSee('@bob')
            ->assertSee('Казань')
            ->assertSee('/avatar.png', false)
            ->assertSee(route('user.profile', ['username' => 'bob']), false)
            ->assertSee('data-friend-count="friends">1</span>', false)
            ->assertSee('Удалить из друзей')
            ->assertSee('Написать сообщение')
            ->assertSee(route('user.friend.messages', ['username' => 'alice', 'friend' => 'bob']), false)
            ->assertSee(route('user.requests', ['username' => 'alice']), false)
            ->assertSee('data-friend-action-form', false);

        $this->actingAs($bob)->get(route('user.friends', ['username' => 'alice']))
            ->assertOk()
            ->assertSee('@bob')
            ->assertDontSee('Удалить из друзей')
            ->assertDontSee('Написать сообщение');
    }

    public function test_friends_page_shows_empty_state_and_paginates(): void
    {
        $alice = $this->member('alice');
        $this->actingAs($alice)->get(route('user.friends', ['username' => 'alice']))
            ->assertOk()
            ->assertSee('Друзей пока нет')
            ->assertSee('data-friend-empty-state', false)
            ->assertSee(route('users', ['username' => 'alice']), false);

        $owner = $this->member('owner');
        for ($i = 1; $i <= 21; $i++) {
            $friend = $this->member('friend'.$i, ['first_name' => 'Друг '.$i]);
            $this->confirmedPair($friend, $owner);
        }

        $this->actingAs($owner)->get(route('user.friends', ['username' => 'owner']))
            ->assertOk()
            ->assertViewHas('friendList', fn ($list) => $list->total() === 21
                && $list->count() === 20
                && $list->lastPage() === 2)
            ->assertSee('data-friend-count="friends">21</span>', false)
            ->assertSee('Далее');
    }
}
