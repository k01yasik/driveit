<?php

namespace App\Repositories\Interfaces;

use App\Message;
use Illuminate\Database\Eloquent\Collection;

interface MessageRepositoryInterface
{
    public function add(int $senderId, int $recipientId, string $text): Message;
    public function getThreads(int $userId): array;
    public function getUnreadCount(int $userId): int;
    public function markRead(int $userId, int $senderId, array $messageIds): void;
    public function getMessages(int $currentUserId, int $friendId): Collection;
}
