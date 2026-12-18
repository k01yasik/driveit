<?php

namespace App\Services\Interfaces;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface FriendServiceInterface
{
    public function getDirectoryStatus(int $userId): array;
    public function getPendingRequestsCount(int $userId): int;
    public function sendFriendRequest(int $senderId, int $recipientId): bool;
    public function getPendingRequests(int $userId): Collection;
    public function paginatePendingRequests(int $userId, int $perPage, int $page): LengthAwarePaginator;
    public function getFriends(int $userId): Collection;
    public function paginateFriends(int $userId, int $perPage, int $page): LengthAwarePaginator;
    public function getOutgoingRequests(int $userId): Collection;
    public function paginateOutgoingRequests(int $userId, int $perPage, int $page): LengthAwarePaginator;
    public function dismissRequest(int $userId, int $otherId, bool $outgoing): void;
    public function removeFriend(int $userId, int $friendId): void;
    public function areFriends(int $userId, int $friendId): bool;
    public function acceptFriendRequest(int $senderId, int $recipientId): bool;
    public function relationship(int $viewerId, int $profileId): string;
    public function friendsCount(int $userId): int;
}
