<?php

namespace Tests\Feature;

use App\Friend;
use App\Message;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Раздел «Сообщения» в rd-дизайне: список диалогов (друзья, превью, время,
 * непрочитанные, пагинация) и переписка (пузыри, русское время, отправка
 * с кнопкой, история по 50, блокировка для не-друзей).
 */
class MessagesPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
        Carbon::setTestNow(Carbon::parse('2026-12-18 12:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function member(string $username, string $first = '', string $last = '', string $city = ''): User
    {
        $user = User::factory()->create([
            'username' => $username,
            'email_verified_at' => now(),
        ]);
        $user->profile()->create([
            'first_name' => $first !== '' ? $first : null,
            'last_name' => $last !== '' ? $last : null,
            'city' => $city !== '' ? $city : null,
            'avatar' => '/avatar.png',
            'public' => true,
        ]);

        return $user;
    }

    private function befriend(User $first, User $second): void
    {
        Friend::create(['user_id' => $first->id, 'friend_id' => $second->id, 'owner' => true, 'confirmed' => true]);
        Friend::create(['user_id' => $second->id, 'friend_id' => $first->id, 'owner' => false, 'confirmed' => true]);
    }

    private function message(User $sender, User $recipient, string $text, ?string $at = null, bool $unread = true): Message
    {
        $message = Message::create([
            'user_id' => $sender->id,
            'friend_id' => $recipient->id,
            'text' => $text,
            'new' => $unread,
        ]);
        if ($at !== null) {
            $message->forceFill(['created_at' => Carbon::parse($at)])->save();
        }

        return $message;
    }

    public function test_inbox_renders_rd_dialogs_with_names_previews_times_and_unread_badges(): void
    {
        $alice = $this->member('alice', 'Алиса', 'Иванова');
        $bob = $this->member('bob_garage', 'Борис', 'Петров', 'Казань');
        $charlie = $this->member('charlie', 'Чарли');
        $dave = $this->member('dave', 'Дейв', 'Смит');
        $this->befriend($alice, $bob);
        $this->befriend($alice, $charlie);
        $this->befriend($alice, $dave);

        $this->message($bob, $alice, 'Привет из Казани', '2026-12-18 11:20:00');
        $this->message($alice, $charlie, '<p>Покатушки <b>в субботу</b>!</p>', '2026-12-18 11:45:00', false);

        $response = $this->actingAs($alice)->get(route('user.messages', ['username' => 'alice']));

        $response->assertOk()
            ->assertSee('rd-messages-page', false)
            ->assertSee('Сообщения')
            ->assertSee('Борис Петров')
            ->assertSee('@bob_garage')
            ->assertSee('Привет из Казани')
            ->assertSee('Чарли')
            ->assertSee('@charlie')
            ->assertSee('Покатушки в субботу!')
            ->assertSee('Начните диалог')
            ->assertSee('@dave')
            ->assertSee('11:20')
            ->assertSee('11:45')
            ->assertSee('data-dialog-unread="1"', false)
            ->assertSee('rd-dialog is-unread', false)
            ->assertSee(route('user.friend.messages', ['username' => 'alice', 'friend' => 'bob_garage']), false)
            ->assertSeeInOrder(['@charlie', '@bob_garage', '@dave'])
            ->assertViewHas('unreadMessageCount', 1);
    }

    public function test_inbox_shows_empty_state_when_there_are_no_friends_and_rejects_foreign_inbox(): void
    {
        $alice = $this->member('alice');
        $bob = $this->member('bob');

        $this->actingAs($alice)->get(route('user.messages', ['username' => 'alice']))
            ->assertOk()
            ->assertViewHas('threads', fn ($threads) => $threads instanceof LengthAwarePaginator && $threads->total() === 0)
            ->assertSee('Пока нет диалогов')
            ->assertSee(route('users', ['username' => 'alice']), false);

        $this->actingAs($bob)->get(route('user.messages', ['username' => 'alice']))->assertForbidden();
    }

    public function test_inbox_paginates_twenty_dialogs_per_page(): void
    {
        $alice = $this->member('alice');
        for ($i = 1; $i <= 22; $i++) {
            $friend = $this->member('friend'.$i, 'Друг '.$i);
            $this->befriend($alice, $friend);
            $this->message($friend, $alice, 'Сообщение '.$i, '2026-12-18 10:00:00');
        }

        $this->actingAs($alice)->get(route('user.messages', ['username' => 'alice']))
            ->assertOk()
            ->assertViewHas('threads', fn ($threads) => $threads instanceof LengthAwarePaginator
                && $threads->total() === 22
                && $threads->count() === 20
                && $threads->lastPage() === 2)
            ->assertSee('Далее');

        $this->get(route('user.messages', ['username' => 'alice', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('threads', fn ($threads) => $threads->count() === 2);
    }

    public function test_conversation_renders_rd_bubbles_russian_times_and_js_contract(): void
    {
        $alice = $this->member('alice', 'Алиса', 'Иванова');
        $bob = $this->member('bob_garage', 'Борис', 'Петров', 'Казань');
        $this->befriend($alice, $bob);
        $incoming = $this->message($bob, $alice, '<p>Привет, <b>Алиса</b>!</p>', '2026-12-17 10:05:00');
        $this->message($alice, $bob, 'Привет!', '2026-12-18 12:00:00', false);

        $response = $this->actingAs($alice)->get(route('user.friend.messages', ['username' => 'alice', 'friend' => 'bob_garage']));

        $response->assertOk()
            ->assertSee('rd-chat', false)
            ->assertSee('rd-bubble--friend', false)
            ->assertSee('rd-bubble--own', false)
            ->assertSee('Борис Петров')
            ->assertSee('@bob_garage')
            ->assertSee('<b>Алиса</b>', false)
            ->assertSee('17 декабря, 10:05')
            ->assertSee('12:00')
            ->assertSee('data-message-url="'.route('message.store', ['username' => 'alice']).'"', false)
            ->assertSee('data-read-url="'.route('message.read', ['username' => 'alice', 'friend' => 'bob_garage']).'"', false)
            ->assertSee('data-friend="'.$bob->id.'"', false)
            ->assertSee('data-message-form', false)
            ->assertSee('data-message-input', false)
            ->assertSee('data-message-send', false)
            ->assertSee('Отправить')
            ->assertSee('Ctrl+Enter')
            ->assertSee(route('user.profile', ['username' => 'bob_garage']), false)
            ->assertViewHas('canSendMessages', true)
            ->assertViewHas('messagesCount', 2)
            ->assertViewHas('hasMore', false);

        $this->assertFalse($incoming->fresh()->new);
    }

    public function test_conversation_shows_latest_fifty_messages_and_older_page_via_before_cursor(): void
    {
        $alice = $this->member('alice');
        $bob = $this->member('bob');
        $this->befriend($alice, $bob);
        for ($i = 1; $i <= 60; $i++) {
            $this->message($bob, $alice, 'Сообщение '.$i, '2026-12-18 09:'.sprintf('%02d', $i % 60).':00');
        }

        $all = $this->actingAs($alice)->get(route('user.friend.messages', ['username' => 'alice', 'friend' => 'bob']));
        $all->assertOk()
            ->assertViewHas('messagesCount', 50)
            ->assertViewHas('hasMore', true)
            ->assertSee('Сообщение 60')
            ->assertSee('Сообщение 11')
            ->assertDontSee('Сообщение 10')
            ->assertSee('Показать более ранние сообщения')
            ->assertSee('before='.$this->messageId('Сообщение 11'), false);

        // открытие переписки помечает прочитанными все входящие, даже те, что старше 50
        $this->assertSame(0, Message::where('friend_id', $alice->id)->where('user_id', $bob->id)->where('new', true)->count());
        $this->assertDatabaseHas('messages', ['id' => $this->messageId('Сообщение 1'), 'new' => false]);

        $older = $this->get(route('user.friend.messages', ['username' => 'alice', 'friend' => 'bob', 'before' => $this->messageId('Сообщение 11')]));
        $older->assertOk()
            ->assertViewHas('messagesCount', 10)
            ->assertViewHas('hasMore', false)
            ->assertSee('Сообщение 10')
            ->assertSee('Сообщение 1')
            ->assertDontSee('Сообщение 11')
            ->assertDontSee('Показать более ранние сообщения');
    }

    public function test_conversation_with_non_friend_shows_friendship_prompt_instead_of_form(): void
    {
        $alice = $this->member('alice');
        $charlie = $this->member('charlie', 'Чарли');

        $this->actingAs($alice)->get(route('user.friend.messages', ['username' => 'alice', 'friend' => 'charlie']))
            ->assertOk()
            ->assertViewHas('canSendMessages', false)
            ->assertSee('Переписка доступна только друзьям')
            ->assertSee('Добавить в друзья')
            ->assertSee('data-friend-action="add"', false)
            ->assertDontSee('data-message-form', false)
            ->assertDontSee('data-message-input', false);

        Friend::create(['user_id' => $charlie->id, 'friend_id' => $alice->id, 'owner' => true]);
        Friend::create(['user_id' => $alice->id, 'friend_id' => $charlie->id, 'owner' => false]);

        $this->get(route('user.friend.messages', ['username' => 'alice', 'friend' => 'charlie']))
            ->assertOk()
            ->assertSee('Принять заявку')
            ->assertDontSee('data-message-form', false);

        $this->get(route('user.friend.messages', ['username' => 'alice', 'friend' => 'alice']))->assertNotFound();
    }

    public function test_sending_message_returns_russian_time(): void
    {
        $alice = $this->member('alice');
        $bob = $this->member('bob');
        $this->befriend($alice, $bob);

        $this->actingAs($alice)->postJson(route('message.store', ['username' => 'alice']), [
            'friend_id' => $bob->id,
            'message' => 'Привет',
        ])->assertOk()
            ->assertJsonPath('text', 'Привет')
            ->assertJsonPath('time', '18 декабря, 2026 12:00');
    }

    private function messageId(string $text): int
    {
        return (int) Message::where('text', $text)->value('id');
    }
}
