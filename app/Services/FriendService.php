<?php

namespace App\Services;

use App\Events\ConfirmFriendRequest;
use App\Events\FriendRequestSent;
use App\Notifications\FriendRequestAccepted;
use App\Notifications\FriendRequestReceived;
use App\Repositories\Interfaces\FriendRepositoryInterface;
use App\Services\Interfaces\FriendServiceInterface;
use App\User;
use Closure;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FriendService implements FriendServiceInterface
{
    public function __construct(private readonly FriendRepositoryInterface $friends)
    {
    }

    /** @return array{confirmedFriends: list<int>, incomingFriends: list<int>, requestedFriends: list<int>} */
    public function getDirectoryStatus(int $userId): array
    {
        $confirmed = $incoming = $outgoing = [];
        foreach ($this->friends->getDirectoryRelationships($userId) as $row) {
            if ($row->confirmed) {
                $confirmed[$row->user_id] = true;
            } elseif ($row->friend_id === $userId) {
                $incoming[$row->user_id] = true;
            } else {
                $outgoing[$row->friend_id] = true;
            }
        }

        return [
            'confirmedFriends' => array_keys($confirmed),
            'incomingFriends' => array_keys($incoming),
            'requestedFriends' => array_keys($incoming + $outgoing),
        ];
    }

    public function getPendingRequestsCount(int $userId): int
    {
        return $this->friends->getPendingRequestsCount($userId);
    }

    public function sendFriendRequest(int $senderId, int $recipientId): bool
    {
        return $this->changePair($senderId, $recipientId, function (User $sender, User $recipient): bool {
            abort_unless($recipient->profile?->public && !$recipient->rip()->exists(), 404);

            if (!$this->friends->createFriendRequest($sender->id, $recipient->id)) {
                return false;
            }

            DB::afterCommit(fn () => FriendRequestSent::dispatch($sender, $recipient));
            DB::afterCommit(fn () => $recipient->notify(new FriendRequestReceived($sender)));

            return true;
        });
    }

    public function acceptFriendRequest(int $senderId, int $recipientId): bool
    {
        return $this->changePair($senderId, $recipientId, function (User $sender, User $recipient): bool {
            if (!$this->friends->confirmFriendRequest($sender->id, $recipient->id)) {
                return false;
            }

            DB::afterCommit(fn () => ConfirmFriendRequest::dispatch($recipient, $sender));
            DB::afterCommit(fn () => $sender->notify(new FriendRequestAccepted($recipient)));

            return true;
        });
    }

    public function getPendingRequests(int $userId): Collection
    {
        return $this->friends->getPendingRequests($userId);
    }

    public function getFriends(int $userId): Collection
    {
        return $this->friends->getFriends($userId);
    }

    public function getOutgoingRequests(int $userId): Collection
    {
        return $this->friends->getOutgoingRequests($userId);
    }

    public function paginatePendingRequests(int $userId, int $perPage, int $page): LengthAwarePaginator
    {
        return $this->friends->paginatePendingRequests($userId, $perPage, $page);
    }

    public function paginateOutgoingRequests(int $userId, int $perPage, int $page): LengthAwarePaginator
    {
        return $this->friends->paginateOutgoingRequests($userId, $perPage, $page);
    }

    public function paginateFriends(int $userId, int $perPage, int $page): LengthAwarePaginator
    {
        return $this->friends->paginateFriends($userId, $perPage, $page);
    }

    public function dismissRequest(int $userId, int $otherId, bool $outgoing): void
    {
        [$senderId, $recipientId] = $outgoing ? [$userId, $otherId] : [$otherId, $userId];

        $this->changePair($senderId, $recipientId, fn () => $this->friends->dismissRequest($senderId, $recipientId));
    }

    public function removeFriend(int $userId, int $friendId): void
    {
        $this->changePair($userId, $friendId, fn () => $this->friends->removeFriend($userId, $friendId));
    }

    public function areFriends(int $userId, int $friendId): bool
    {
        return $userId !== $friendId && $this->friends->areFriends($userId, $friendId);
    }

    /**
     * Состояние отношения зрителя к профилю: self, friends, outgoing, incoming, none.
     * Зеркальные строки без владельца (недописанная заявка) не считаются.
     */
    public function relationship(int $viewerId, int $profileId): string
    {
        if ($viewerId === $profileId) {
            return 'self';
        }

        $rows = $this->friends->getRelationshipRows($viewerId, $profileId);

        if ($rows->contains(fn ($row) => (bool) $row->confirmed)) {
            return 'friends';
        }

        if ($rows->contains(fn ($row) => (int) $row->user_id === $viewerId && (bool) $row->owner)) {
            return 'outgoing';
        }

        if ($rows->contains(fn ($row) => (int) $row->friend_id === $viewerId)) {
            return 'incoming';
        }

        return 'none';
    }

    public function friendsCount(int $userId): int
    {
        return $this->friends->countConfirmedFriends($userId);
    }

    /** @param Closure(User, User): (bool|null) $change */
    private function changePair(int $firstId, int $secondId, Closure $change): bool
    {
        if ($firstId === $secondId) {
            return false;
        }

        return DB::transaction(function () use ($firstId, $secondId, $change): bool {
            return $change(...$this->friends->lockUsers($firstId, $secondId)) ?? false;
        }, 3);
    }
}
