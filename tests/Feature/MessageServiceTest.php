<?php

namespace Tests\Feature;

use App\Events\MessageSaved;
use App\Friend;
use App\Message;
use App\Repositories\Interfaces\MessageRepositoryInterface;
use App\Repositories\MessageRepository;
use App\Services\MessageService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class MessageServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_send_validates_empty_and_long_text_and_broadcasts_the_saved_message(): void
    {
        [$sender, $recipient] = $this->friends();
        Event::fake([MessageSaved::class]);
        $url = route('message.store', $sender->username);

        $this->actingAs($sender);
        foreach (['<p>&nbsp;</p>', str_repeat('а', 5001)] as $text) {
            $this->postJson($url, ['friend_id' => $recipient->id, 'message' => $text])
                ->assertUnprocessable()->assertJsonValidationErrors('message');
        }

        $text = str_repeat('а', 1000);
        $this->postJson($url, ['friend_id' => $recipient->id, 'message' => $text])
            ->assertOk()->assertJsonPath('text', $text);
        $message = Message::sole();
        $this->assertSame($text, $message->text);
        Event::assertDispatched(MessageSaved::class, function (MessageSaved $event) use ($message, $recipient): bool {
            return $event->broadcastOn()->name === 'private-user.'.$recipient->id
                && $event->broadcastWith()['message']['id'] === $message->id;
        });
    }

    public function test_rolling_back_a_send_does_not_dispatch_an_event(): void
    {
        [$sender, $recipient] = $this->friends();
        Event::fake([MessageSaved::class]);

        DB::beginTransaction();
        try {
            app(MessageService::class)->send($sender, $recipient->id, 'Discard this message');
            $this->assertDatabaseCount('messages', 1);
            Event::assertNotDispatched(MessageSaved::class);
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseCount('messages', 0);
        Event::assertNotDispatched(MessageSaved::class);
    }

    public function test_opening_a_dialogue_marks_only_messages_in_its_snapshot(): void
    {
        [$reader, $sender] = $this->friends();
        $data = ['user_id' => $sender->id, 'friend_id' => $reader->id, 'text' => 'Visible'];
        DB::table('messages')->insert($data + ['id' => 20, 'created_at' => now()]);
        $repository = $this->partialMock(MessageRepository::class);
        $repository->shouldReceive('getMessages')->once()->with($reader->id, $sender->id)
            ->andReturnUsing(function (int $readerId, int $senderId) use ($data) {
                $snapshot = (new MessageRepository())->getMessages($readerId, $senderId);
                DB::table('messages')->insert(array_replace($data, ['id' => 10, 'text' => 'Arrived late']));

                return $snapshot;
            });
        $this->app->instance(MessageRepositoryInterface::class, $repository);

        $this->assertSame([20], array_column(app(MessageService::class)->getConversation($reader->id, $sender->id), 'id'));
        $this->assertFalse(Message::findOrFail(20)->new);
        $this->assertTrue(Message::findOrFail(10)->new);
    }

    /** @return array{User, User} */
    private function friends(): array
    {
        [$sender, $recipient] = User::factory()->count(2)->create(['email_verified_at' => now()])->all();
        Friend::create(['user_id' => $recipient->id, 'friend_id' => $sender->id, 'owner' => false, 'confirmed' => true]);

        return [$sender, $recipient];
    }
}
