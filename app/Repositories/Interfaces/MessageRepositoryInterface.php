<?php

namespace App\Repositories\Interfaces;

use App\Message;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;

interface MessageRepositoryInterface
{
    public function add(int $senderId, int $recipientId, string $text): Message;
    public function getThreads(int $userId): array;

    /** @return BaseCollection сводки по собеседникам: peer_id, latest_id, unread_count (свежие сверху) */
    public function getThreadSummaries(int $userId): BaseCollection;

    /** @return Collection сообщения по id, ключ — id */
    public function getMessagesByIds(array $ids): Collection;

    /** @return array{messages: Collection, has_more: bool} последние $limit сообщений (или до $beforeId) по возрастанию */
    public function getMessagesPage(int $currentUserId, int $friendId, ?int $beforeId, int $limit): array;

    public function markConversationRead(int $userId, int $friendId): void;

    public function getUnreadCount(int $userId): int;
    public function markRead(int $userId, int $senderId, array $messageIds): void;
    public function getMessages(int $currentUserId, int $friendId): Collection;
}
