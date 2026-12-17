<?php

namespace Tests\Feature;

use App\Events\ConfirmFriendRequest;
use App\Events\FriendRequestSent;
use App\Friend;
use App\Services\Interfaces\FriendServiceInterface;
use App\Services\ProfileService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class FriendServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_request_is_rolled_back_when_its_second_record_cannot_be_saved(): void
    {
        $sender = $this->user();
        $recipient = $this->user();
        Event::fake([FriendRequestSent::class]);
        Friend::creating(fn (Friend $friend) => $friend->owner ? null : false);

        $this->actingAs($sender)->postJson(route('users.store'), ['friend_id' => $recipient->id])
            ->assertServerError();
        $this->assertDatabaseCount('friends', 0);
        Event::assertNotDispatched(FriendRequestSent::class);
    }

    public function test_notifications_wait_for_commit_and_disappear_on_rollback(): void
    {
        $sender = $this->user();
        $recipient = $this->user();
        $friends = app(FriendServiceInterface::class);
        Event::fake([FriendRequestSent::class, ConfirmFriendRequest::class]);

        DB::beginTransaction();
        try {
            $this->assertTrue($friends->sendFriendRequest($sender->id, $recipient->id));
            Event::assertNotDispatched(FriendRequestSent::class);
        } finally {
            DB::rollBack();
        }
        $this->assertDatabaseCount('friends', 0);
        Event::assertNotDispatched(FriendRequestSent::class);

        $this->assertTrue($friends->sendFriendRequest($sender->id, $recipient->id));
        Event::assertDispatchedTimes(FriendRequestSent::class, 1);
        DB::beginTransaction();
        try {
            $this->assertTrue($friends->acceptFriendRequest($sender->id, $recipient->id));
            Event::assertNotDispatched(ConfirmFriendRequest::class);
        } finally {
            DB::rollBack();
        }
        $this->assertFalse($friends->areFriends($sender->id, $recipient->id));
        Event::assertNotDispatched(ConfirmFriendRequest::class);
    }

    public function test_an_orphaned_mirror_does_not_hide_the_send_request_action(): void
    {
        $sender = $this->user();
        $recipient = $this->user();
        Friend::create(['user_id' => $recipient->id, 'friend_id' => $sender->id, 'owner' => false]);
        Event::fake([FriendRequestSent::class, ConfirmFriendRequest::class]);

        $friends = app(FriendServiceInterface::class);
        $this->assertSame([], $friends->getDirectoryStatus($recipient->id)['requestedFriends']);
        $this->actingAs($sender)->postJson(route('users.store'), ['friend_id' => $recipient->id])->assertOk();
        $this->assertSame([$sender->id], $friends->getDirectoryStatus($recipient->id)['incomingFriends']);
        $this->assertSame(1, $friends->getPendingRequestsCount($recipient->id));
        $this->assertDatabaseCount('friends', 2);

        $this->actingAs($recipient)->postJson(route('user.requests.confirmation'), ['id' => $sender->id])
            ->assertNoContent();
        $this->assertSame([$sender->id], $friends->getDirectoryStatus($recipient->id)['confirmedFriends']);
        $this->assertTrue($friends->areFriends($sender->id, $recipient->id));
        $this->assertTrue($friends->areFriends($recipient->id, $sender->id));
    }

    public function test_relationship_reports_each_friendship_state_and_counts_confirmed_friends(): void
    {
        $alice = $this->user();
        $bob = $this->user();
        $charlie = $this->user();
        $friends = app(FriendServiceInterface::class);

        $this->assertSame('self', $friends->relationship($alice->id, $alice->id));
        $this->assertSame('none', $friends->relationship($alice->id, $bob->id));
        $this->assertSame(0, $friends->friendsCount($alice->id));

        $this->assertTrue($friends->sendFriendRequest($alice->id, $bob->id));
        $this->assertSame('outgoing', $friends->relationship($alice->id, $bob->id));
        $this->assertSame('incoming', $friends->relationship($bob->id, $alice->id));
        $this->assertSame(0, $friends->friendsCount($bob->id));

        $this->assertTrue($friends->acceptFriendRequest($alice->id, $bob->id));
        $this->assertSame('friends', $friends->relationship($alice->id, $bob->id));
        $this->assertSame('friends', $friends->relationship($bob->id, $alice->id));
        $this->assertSame(1, $friends->friendsCount($alice->id));
        $this->assertSame(1, $friends->friendsCount($bob->id));

        Friend::create(['user_id' => $charlie->id, 'friend_id' => $alice->id, 'owner' => false]);
        $this->assertSame('none', $friends->relationship($alice->id, $charlie->id));
        $this->assertSame('none', $friends->relationship($charlie->id, $alice->id));
        $this->assertSame(1, $friends->friendsCount($alice->id));

        $friends->removeFriend($alice->id, $bob->id);
        $this->assertSame('none', $friends->relationship($alice->id, $bob->id));
        $this->assertSame('none', $friends->relationship($bob->id, $alice->id));
        $this->assertSame(0, $friends->friendsCount($alice->id));
    }

    private function user(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        app(ProfileService::class)->initialize($user)->update(['public' => true]);

        return $user;
    }
}
