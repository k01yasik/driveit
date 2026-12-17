<?php

namespace App\Repositories\Interfaces;

use App\User;
use Illuminate\Support\Collection;

interface FriendRepositoryInterface
{
    /** @return array{User, User} */
    public function lockUsers(int $firstId, int $secondId): array;

    public function getPendingRequestsCount(int $userId): int;
    public function createFriendRequest(int $senderId, int $recipientId): bool;
    public function getPendingRequests(int $userId): Collection;
    public function getFriends(int $userId): Collection;
    public function confirmFriendRequest(int $senderId, int $recipientId): bool;
    public function getOutgoingRequests(int $userId): Collection;
    public function dismissRequest(int $senderId, int $recipientId): void;
    public function removeFriend(int $userId, int $friendId): void;
    public function areFriends(int $userId, int $friendId): bool;
    public function getDirectoryRelationships(int $userId): Collection;
    public function getRelationshipRows(int $userId, int $otherId): Collection;
    public function countConfirmedFriends(int $userId): int;
}
