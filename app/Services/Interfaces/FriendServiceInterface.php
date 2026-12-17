<?php

namespace App\Services\Interfaces;

use Illuminate\Support\Collection;

interface FriendServiceInterface
{
    public function getDirectoryStatus(int $userId): array;
    public function getPendingRequestsCount(int $userId): int;
    public function sendFriendRequest(int $senderId, int $recipientId): bool;
    public function getPendingRequests(int $userId): Collection;
    public function getFriends(int $userId): Collection;
    public function getOutgoingRequests(int $userId): Collection;
    public function dismissRequest(int $userId, int $otherId, bool $outgoing): void;
    public function removeFriend(int $userId, int $friendId): void;
    public function areFriends(int $userId, int $friendId): bool;
    public function acceptFriendRequest(int $senderId, int $recipientId): bool;
    public function relationship(int $viewerId, int $profileId): string;
    public function friendsCount(int $userId): int;
}
