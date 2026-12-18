<?php

namespace App\Repositories;

use App\Friend;
use App\Repositories\Interfaces\FriendRepositoryInterface;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use RuntimeException;

class FriendRepository implements FriendRepositoryInterface
{
    public function lockUsers(int $firstId, int $secondId): array
    {
        $first = User::whereKey(min($firstId, $secondId))->lockForUpdate()->firstOrFail();
        $second = User::whereKey(max($firstId, $secondId))->lockForUpdate()->firstOrFail();

        return $first->id === $firstId ? [$first, $second] : [$second, $first];
    }

    public function getPendingRequestsCount(int $userId): int
    {
        return Friend::pendingRequestsToUser($userId)->distinct()->count('user_id');
    }

    public function createFriendRequest(int $senderId, int $recipientId): bool
    {
        $pair = $this->between($senderId, $recipientId);
        $existing = (clone $pair)->where(fn (Builder $row) => $row->where('owner', true)->orWhere('confirmed', true))
            ->lockForUpdate()->first(['id']);
        if ($existing !== null) {
            return false;
        }

        // A pending mirror without the sender's row is left over from an incomplete request.
        $pair->delete();
        $this->save(new Friend(['user_id' => $senderId, 'friend_id' => $recipientId, 'owner' => true]));
        $this->save(new Friend(['user_id' => $recipientId, 'friend_id' => $senderId, 'owner' => false]));

        return true;
    }

    public function getPendingRequests(int $userId): Collection
    {
        return Friend::with('user.profile')->pendingRequestsToUser($userId)
            ->orderBy('id')->get()->unique('user_id')->values();
    }

    public function getFriends(int $userId): Collection
    {
        return Friend::with('user.profile')->confirmedFriendsOfUser($userId)
            ->orderBy('id')->get()->unique('user_id')->values();
    }

    public function confirmFriendRequest(int $senderId, int $recipientId): bool
    {
        $updated = Friend::pendingRequestsToUser($recipientId)
            ->where('user_id', $senderId)->update(['confirmed' => true]);

        if ($updated === 0) {
            return false;
        }

        $reverse = $this->direction($recipientId, $senderId);
        if ((clone $reverse)->lockForUpdate()->first(['id']) !== null) {
            $reverse->where('confirmed', false)->update(['confirmed' => true]);
        } else {
            $this->save(new Friend([
                'user_id' => $recipientId, 'friend_id' => $senderId, 'owner' => false, 'confirmed' => true,
            ]));
        }

        return true;
    }

    public function getOutgoingRequests(int $userId): Collection
    {
        return Friend::with('recipient.profile')->where('user_id', $userId)
            ->where('owner', true)->where('confirmed', false)
            ->orderBy('id')->get()->unique('friend_id')->values();
    }

    /**
     * Входящие заявки постранично: одна строка на отправителя (min(id), как unique('user_id')
     * в getPendingRequests) — дубли прежних неполных заявок в выборку не попадают.
     */
    public function paginatePendingRequests(int $userId, int $perPage, int $page): LengthAwarePaginator
    {
        return $this->paginatePairs(
            $this->firstRowPer('user_id', fn (Builder $rows) => $rows
                ->where('friend_id', $userId)->where('confirmed', false)->where('owner', true)),
            'user.profile',
            $perPage,
            $page
        );
    }

    public function paginateOutgoingRequests(int $userId, int $perPage, int $page): LengthAwarePaginator
    {
        return $this->paginatePairs(
            $this->firstRowPer('friend_id', fn (Builder $rows) => $rows
                ->where('user_id', $userId)->where('owner', true)->where('confirmed', false)),
            'recipient.profile',
            $perPage,
            $page
        );
    }

    public function paginateFriends(int $userId, int $perPage, int $page): LengthAwarePaginator
    {
        return $this->paginatePairs(
            $this->firstRowPer('user_id', fn (Builder $rows) => $rows
                ->where('friend_id', $userId)->where('confirmed', true)),
            'user.profile',
            $perPage,
            $page
        );
    }

    /** @param \Illuminate\Database\Query\Builder $ids */
    private function paginatePairs($ids, string $relation, int $perPage, int $page): LengthAwarePaginator
    {
        return Friend::with($relation)
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /** @param callable(Builder): void $scope */
    private function firstRowPer(string $column, callable $scope)
    {
        $query = Friend::query()->selectRaw('min(id)');
        $scope($query);

        return $query->groupBy($column);
    }

    public function dismissRequest(int $senderId, int $recipientId): void
    {
        Friend::pendingRequestsToUser($recipientId)->where('user_id', $senderId)->delete();
        $this->direction($recipientId, $senderId)->where('owner', false)->where('confirmed', false)->delete();
    }

    public function removeFriend(int $userId, int $friendId): void
    {
        $pair = $this->between($userId, $friendId);
        if ((clone $pair)->where('confirmed', true)->lockForUpdate()->first(['id']) !== null) {
            $pair->delete();
        }
    }

    public function areFriends(int $userId, int $friendId): bool
    {
        return Friend::confirmedFriendsOfUser($userId)->where('user_id', $friendId)->exists();
    }

    public function getDirectoryRelationships(int $userId): Collection
    {
        return Friend::query()->where(function (Builder $rows) use ($userId): void {
            $rows->where(fn (Builder $incoming) => $incoming->where('friend_id', $userId)
                ->where(fn (Builder $row) => $row->where('owner', true)->orWhere('confirmed', true)))
                ->orWhere(fn (Builder $outgoing) => $outgoing->where('user_id', $userId)
                    ->where('owner', true)->where('confirmed', false));
        })->whereColumn('user_id', '<>', 'friend_id')->get(['user_id', 'friend_id', 'confirmed']);
    }

    public function getRelationshipRows(int $userId, int $otherId): Collection
    {
        return Friend::query()
            ->where(fn (Builder $pair) => $pair
                ->where(fn (Builder $row) => $row->where('user_id', $userId)->where('friend_id', $otherId))
                ->orWhere(fn (Builder $row) => $row->where('user_id', $otherId)->where('friend_id', $userId)))
            ->where(fn (Builder $row) => $row->where('owner', true)->orWhere('confirmed', true))
            ->get(['user_id', 'friend_id', 'owner', 'confirmed']);
    }

    public function countConfirmedFriends(int $userId): int
    {
        return Friend::confirmedFriendsOfUser($userId)->distinct()->count('user_id');
    }

    private function direction(int $userId, int $friendId): Builder
    {
        return Friend::where('user_id', $userId)->where('friend_id', $friendId);
    }

    private function between(int $firstId, int $secondId): Builder
    {
        return Friend::where(fn (Builder $pair) => $pair
            ->where(fn (Builder $row) => $row->where('user_id', $firstId)->where('friend_id', $secondId))
            ->orWhere(fn (Builder $row) => $row->where('user_id', $secondId)->where('friend_id', $firstId)));
    }

    private function save(Friend $friend): void
    {
        if (!$friend->save()) {
            throw new RuntimeException('Could not save the friendship record.');
        }
    }
}
