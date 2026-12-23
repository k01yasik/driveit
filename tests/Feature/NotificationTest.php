<?php

namespace Tests\Feature;

use App\Comment;
use App\Notifications\FriendRequestReceived;
use App\Notifications\PostCommentPublished;
use App\Post;
use App\Services\AdminCommentService;
use App\Services\Interfaces\FriendServiceInterface;
use App\Services\MessageService;
use App\Services\RatingService;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\BroadcastNotificationCreated;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Уведомления пользователя: меню в шапке, страница списка, полный текст,
 * «прочитать все» и создание уведомлений источниками.
 */
class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
    }

    // ------------------------------------------------------------------ меню шапки

    public function test_the_header_menu_shows_only_the_five_latest_notifications(): void
    {
        $user = $this->user('driver');
        $this->actingAs($user);

        for ($number = 1; $number <= 6; $number++) {
            $this->notification($user, ['title' => 'Уведомление ' . $number], now()->subMinutes(10 - $number));
        }

        $html = Blade::render('<x-rd.header />');

        $this->assertStringContainsString('Уведомление 6', $html);
        $this->assertStringContainsString('Уведомление 2', $html);
        $this->assertStringNotContainsString('Уведомление 1', $html);
        $this->assertSame(5, substr_count($html, 'data-rd-unread'));
        $this->assertStringContainsString('rd-notifications__dot', $html);
        $this->assertStringContainsString('Непрочитанных уведомлений: 6', $html);
        $this->assertStringContainsString('Прочитать все', $html);
        $this->assertStringContainsString('action="' . route('user.notifications.read-all', $user->username) . '"', $html);
        $this->assertStringContainsString('href="' . route('user.notifications', $user->username) . '"', $html);
        $this->assertStringContainsString('Все уведомления', $html);

        // Каждая строка меню ведёт на страницу своего уведомления, а самая старая — уже вне меню.
        foreach ($user->notifications()->take(5)->get() as $item) {
            $this->assertStringContainsString(
                'href="' . route('user.notifications.show', ['username' => $user->username, 'notification' => $item->id]) . '"',
                $html
            );
        }

        $this->assertStringNotContainsString(
            'href="' . route('user.notifications.show', ['username' => $user->username, 'notification' => $user->notifications()->get()->last()->id]) . '"',
            $html
        );
    }

    public function test_the_menu_opens_the_notification_page_and_marks_it_read(): void
    {
        $user = $this->user('driver');
        $this->actingAs($user);
        $target = route('user.requests', $user->username);
        $this->notification($user, [
            'title' => 'Заявка в друзья',
            'body' => 'Полный текст заявки.',
            'url' => $target,
        ]);

        $notification = $user->notifications()->sole();
        $show = route('user.notifications.show', ['username' => $user->username, 'notification' => $notification->id]);

        $html = Blade::render('<x-rd.header />');

        // Строка меню ведёт на страницу уведомления, а не сразу на объект уведомления.
        $this->assertStringContainsString('href="' . $show . '"', $html);
        $this->assertStringNotContainsString('href="' . $target . '"', $html);

        // Объект доступен кнопкой «Перейти» на странице уведомления, и переход ставит «прочитано».
        $this->actingAs($user)->get($show)
            ->assertOk()
            ->assertSee('Полный текст заявки.')
            ->assertSee('href="' . $target . '"', false);

        $this->assertNotNull($user->notifications()->find($notification->id)->read_at);
    }

    public function test_read_notifications_keep_the_menu_but_drop_the_dot(): void
    {
        $user = $this->user('driver');
        $this->actingAs($user);
        $this->notification($user, ['title' => 'Прочитанное уведомление'], now()->subHour());

        $user->notifications()->update(['read_at' => now()]);

        $html = Blade::render('<x-rd.header />');

        $this->assertStringContainsString('Прочитанное уведомление', $html);
        $this->assertStringNotContainsString('data-rd-unread', $html);
        $this->assertStringNotContainsString('rd-notifications__dot', $html);
        $this->assertStringContainsString('Пока нет уведомлений', Blade::render('<x-rd.header-notifications />'));
    }

    public function test_read_all_marks_only_the_current_users_notifications(): void
    {
        $user = $this->user('driver');
        $other = $this->user('other');
        $this->notification($user, ['title' => 'Моё уведомление']);
        $this->notification($other, ['title' => 'Чужое уведомление']);

        $this->actingAs($user)
            ->from(route('page.home'))
            ->post(route('user.notifications.read-all', $user->username))
            ->assertRedirect(route('page.home'));

        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
        $this->assertStringNotContainsString('rd-notifications__dot', Blade::render('<x-rd.header />'));
    }

    // ------------------------------------------------------------------ список и просмотр

    public function test_the_list_page_paginates_notifications_newest_first(): void
    {
        $user = $this->user('driver');

        // Подписи берём по телу уведомления: те же заголовки показывает меню шапки.
        for ($number = 1; $number <= 25; $number++) {
            $this->notification(
                $user,
                ['title' => 'Событие ' . $number, 'body' => 'Описание события ' . $number],
                now()->subMinutes(30 - $number)
            );
        }

        $url = route('user.notifications', $user->username);

        $this->actingAs($user)->get($url)
            ->assertOk()
            ->assertSee('Описание события 25')
            ->assertSee('Описание события 6')
            ->assertDontSee('Описание события 5')
            ->assertSee('href="' . $url . '?page=2"', false);

        $this->actingAs($user)->get($url . '?page=2')
            ->assertOk()
            ->assertSee('Описание события 5')
            ->assertDontSee('Описание события 25');
    }


    public function test_the_list_page_offers_read_all_only_while_there_are_unread_notifications(): void
    {
        $user = $this->user('driver');
        $this->notification($user, ['title' => 'Новое событие', 'body' => 'Текст события']);
        $url = route('user.notifications', $user->username);
        $action = route('user.notifications.read-all', $user->username);

        $this->actingAs($user)->get($url)
            ->assertOk()
            ->assertSee('Прочитать все')
            ->assertSee('action="' . $action . '"', false);

        $this->actingAs($user)->from($url)->post($action)->assertRedirect($url);
        $this->assertSame(0, $user->unreadNotifications()->count());

        // прочитанные остаются в списке, но кнопки «Прочитать все» уже нет
        $this->actingAs($user)->get($url)
            ->assertOk()
            ->assertDontSee('Прочитать все')
            ->assertDontSee('action="' . $action . '"', false)
            ->assertSee('Текст события');
    }

    public function test_the_list_page_without_notifications_has_no_read_all_button(): void
    {
        $user = $this->user('driver');

        $this->actingAs($user)->get(route('user.notifications', $user->username))
            ->assertOk()
            ->assertDontSee('Прочитать все');
    }

    public function test_opening_a_notification_shows_the_full_text_and_marks_it_read(): void
    {
        $user = $this->user('driver');
        $this->notification($user, [
            'title' => 'Новый комментарий к записи',
            'body' => 'Михаил Орлов оставил комментарий к записи «BMW E46»: спасибо за разбор.',
            'url' => '/posts/bmw-e46',
        ]);

        $id = $user->notifications()->sole()->id;
        $show = route('user.notifications.show', [$user->username, $id]);

        $this->actingAs($user)->get($show)
            ->assertOk()
            ->assertSee('Новый комментарий к записи')
            ->assertSee('спасибо за разбор')
            ->assertSee('/posts/bmw-e46', false);

        $this->assertNotNull($user->notifications()->find($id)->read_at);

        // повторное открытие ничего не ломает
        $this->actingAs($user)->get($show)->assertOk();
    }

    public function test_guests_and_other_users_cannot_read_foreign_notifications(): void
    {
        $owner = $this->user('owner');
        $stranger = $this->user('stranger');
        $this->notification($owner, ['title' => 'Секрет']);

        $id = $owner->notifications()->sole()->id;

        $this->get(route('user.notifications', $owner->username))->assertRedirect(route('login'));
        $this->actingAs($stranger)->get(route('user.notifications', $owner->username))->assertForbidden();
        $this->actingAs($stranger)->get(route('user.notifications.show', [$owner->username, $id]))->assertForbidden();
        $this->actingAs($owner)->get(route('user.notifications.show', [$owner->username, (string) Str::uuid()]))->assertNotFound();
    }

    // ------------------------------------------------------------------ источники

    public function test_a_friend_request_and_its_confirmation_notify_the_other_side(): void
    {
        $sender = $this->user('sender');
        $recipient = $this->user('recipient');
        $friends = app(FriendServiceInterface::class);

        $this->assertTrue($friends->sendFriendRequest($sender->id, $recipient->id));

        $received = $recipient->notifications()->sole();
        $this->assertSame('Заявка в друзья', $received->data['title']);
        $this->assertStringContainsString('отправил вам заявку в друзья', $received->data['body']);
        $this->assertSame(route('user.requests', $recipient->username), $received->data['url']);
        $this->assertSame(0, $sender->notifications()->count());

        $this->assertTrue($friends->acceptFriendRequest($sender->id, $recipient->id));

        $accepted = $sender->notifications()->sole();
        $this->assertSame('Заявка принята', $accepted->data['title']);
        $this->assertSame(route('user.profile', $recipient->username), $accepted->data['url']);
    }

    public function test_a_new_message_notifies_the_recipient_with_a_plain_text_preview(): void
    {
        $sender = $this->user('sender');
        $recipient = $this->user('recipient');
        $friends = app(FriendServiceInterface::class);
        $friends->sendFriendRequest($sender->id, $recipient->id);
        $friends->acceptFriendRequest($sender->id, $recipient->id);
        $recipient->notifications()->delete();

        app(MessageService::class)->send($sender, $recipient->id, '<p>Привет, как дела?</p>');

        $notification = $recipient->notifications()->sole();
        $this->assertSame('Новое сообщение', $notification->data['title']);
        $this->assertStringContainsString('Привет, как дела?', $notification->data['body']);
        $this->assertStringNotContainsString('<p>', $notification->data['body']);
        $this->assertSame(
            route('user.friend.messages', ['username' => $recipient->username, 'friend' => $sender->username]),
            $notification->data['url']
        );
    }

    public function test_only_a_published_comment_notifies_the_author_and_the_reply_target(): void
    {
        $author = $this->user('author');
        $commenter = $this->user('commenter');
        $replier = $this->user('replier');
        $post = $this->publishedPost($author, 'BMW E46: что проверить перед покупкой');

        $comment = $this->comment($commenter, $post, '<b>Спасибо за разбор</b>');
        $admin = app(AdminCommentService::class);

        // черновик-комментарий уведомлений не порождает — до модерации его никто не видит
        $this->assertSame(0, $author->notifications()->count());

        $admin->publish($comment->id);

        $notification = $author->notifications()->sole();
        $this->assertSame('Новый комментарий к записи', $notification->data['title']);
        $this->assertStringContainsString('BMW E46: что проверить перед покупкой', $notification->data['body']);
        $this->assertStringContainsString('Спасибо за разбор', $notification->data['body']);
        $this->assertSame(route('posts.show', $post->slug) . '#comment-' . $comment->id, $notification->data['url']);

        // снятие с публикации уведомление не создаёт, возврат — создаёт
        $admin->publish($comment->id);
        $this->assertSame(1, $author->notifications()->count());
        $admin->publish($comment->id);
        $this->assertSame(2, $author->notifications()->count());

        $reply = $this->comment($replier, $post, 'Согласен', $comment->id);
        $admin->publish($reply->id);

        $replyNotification = $commenter->notifications()->sole();
        $this->assertSame('Ответ на ваш комментарий', $replyNotification->data['title']);
        $this->assertSame(route('posts.show', $post->slug) . '#comment-' . $reply->id, $replyNotification->data['url']);
        // автор записи — не автор комментария, поэтому получает и уведомление об ответе
        $this->assertSame(3, $author->notifications()->count());
    }

    public function test_a_new_rating_notifies_the_author_once_per_vote(): void
    {
        $author = $this->user('author');
        $voter = $this->user('voter');
        $post = $this->publishedPost($author, 'Поездка на Байкал');
        $ratings = app(RatingService::class);

        $this->assertSame(1, $ratings->toggleRating($post->id, $voter->id));

        $notification = $author->notifications()->sole();
        $this->assertSame('Ваша запись понравилась', $notification->data['title']);
        $this->assertStringContainsString('Поездка на Байкал', $notification->data['body']);
        $this->assertSame(route('posts.show', $post->slug), $notification->data['url']);

        // снятие оценки — без уведомления, повторная оценка — новое
        $ratings->toggleRating($post->id, $voter->id);
        $this->assertSame(1, $author->notifications()->count());
        $ratings->toggleRating($post->id, $voter->id);
        $this->assertSame(2, $author->notifications()->count());

        // своя оценка себя не уведомляет
        $ratings->toggleRating($post->id, $author->id);
        $this->assertSame(2, $author->notifications()->count());
    }

    public function test_the_maintenance_command_reminds_once_until_the_notification_is_read(): void
    {
        $owner = $this->user('driver');
        $car = $owner->cars()->create(['make' => 'Toyota', 'model' => 'Celica']);
        $reminder = $car->maintenanceReminders()->create(['title' => 'Замена масла', 'due_on' => today()->subDay()]);

        $this->artisan('notifications:maintenance-due')->assertSuccessful();

        $notification = $owner->notifications()->sole();
        $this->assertSame('Пора на техобслуживание', $notification->data['title']);
        $this->assertStringContainsString('Toyota Celica', $notification->data['body']);
        $this->assertStringContainsString('Замена масла', $notification->data['body']);
        $this->assertSame($reminder->id, $notification->data['reminder_id']);

        $this->artisan('notifications:maintenance-due')->assertSuccessful();
        $this->assertSame(1, $owner->notifications()->count());

        $notification->markAsRead();
        $this->artisan('notifications:maintenance-due')->assertSuccessful();
        $this->assertSame(2, $owner->notifications()->count());
    }

    // ------------------------------------------------------------------ realtime

    public function test_notifications_travel_to_the_same_private_channel_as_messages(): void
    {
        $recipient = $this->user('recipient');
        $sender = $this->user('sender');
        $notification = new FriendRequestReceived($sender);

        $this->assertSame(['database', 'broadcast'], $notification->via($recipient));
        // канал тот же, что у MessageSaved: клиент слушает один приватный канал user.{id}
        $this->assertSame('user.' . $recipient->id, $recipient->receivesBroadcastNotificationsOn($notification));

        Event::fake([BroadcastNotificationCreated::class]);
        $recipient->notify($notification);

        Event::assertDispatched(BroadcastNotificationCreated::class, function (BroadcastNotificationCreated $event) use ($recipient) {
            $this->assertSame('Заявка в друзья', $event->broadcastWith()['title']);
            $this->assertSame(route('user.requests', $recipient->username), $event->broadcastWith()['url']);
            $this->assertNotEmpty($event->broadcastWith()['id']);
            $this->assertSame(FriendRequestReceived::class, $event->broadcastWith()['type']);

            return $event->broadcastOn()[0]->name === 'private-user.' . $recipient->id;
        });

        // broadcast не подменяет database-канал: запись в таблице остаётся
        $this->assertSame(1, $recipient->notifications()->count());
    }

    // ------------------------------------------------------------------ помощники

    private function user(string $username): User
    {
        $id = DB::table('users')->insertGetId([
            'username' => $username,
            'email' => $username . '@example.test',
            'email_verified_at' => now(),
        ]);
        DB::table('profiles')->insert([
            'user_id' => $id,
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
            'avatar' => '/avatar.png',
            'public' => true,
        ]);

        return User::findOrFail($id);
    }

    private function publishedPost(User $author, string $title): Post
    {
        return Post::factory()->create([
            'user_id' => $author->id,
            'name' => $title,
            'title' => $title,
            'slug' => 'post-' . Str::lower(Str::random(8)),
            'is_published' => true,
            'date_published' => now()->subMinute(),
        ]);
    }

    private function comment(User $user, Post $post, string $message, ?int $parentId = null): Comment
    {
        $id = DB::table('comments')->insertGetId([
            'user_id' => $user->id,
            'post_id' => $post->id,
            'message' => $message,
            'is_verified' => false,
            'level' => $parentId === null ? 0 : 1,
            'parent_id' => $parentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Comment::findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    private function notification(User $user, array $data, ?Carbon $createdAt = null): void
    {
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => PostCommentPublished::class,
            'data' => $data + ['body' => 'Полный текст уведомления', 'icon' => 'comment', 'actor' => null],
            'read_at' => null,
            'created_at' => $createdAt ?? now(),
            'updated_at' => $createdAt ?? now(),
        ]);
    }
}
