<?php

namespace App\Repositories;

use App\Repositories\Interfaces\MessageRepositoryInterface;
use App\Message;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use RuntimeException;

class MessageRepository implements MessageRepositoryInterface
{
    public function add(int $senderId, int $recipientId, string $text): Message
    {
        $message = new Message(['user_id' => $senderId, 'friend_id' => $recipientId, 'text' => $text, 'new' => true]);
        if (!$message->save()) {
            throw new RuntimeException('Could not save the message.');
        }

        return $message;
    }

    public function getThreads(int $userId): array
    {
        $summaries = $this->getThreadSummaries($userId);
        $peers = User::with('profile')->whereKey($summaries->pluck('peer_id')->all())->get()->keyBy('id');
        $latest = $this->getMessagesByIds($summaries->pluck('latest_id')->all());

        return $summaries->mapWithKeys(fn ($summary) => [$summary->peer_id => [
            'user' => $peers[$summary->peer_id],
            'latest' => $latest[$summary->latest_id],
            'unread' => (int) $summary->unread_count,
        ]])->all();
    }

    public function getThreadSummaries(int $userId): BaseCollection
    {
        $incoming = Message::query()->where('friend_id', $userId)
            ->selectRaw('user_id AS peer_id, id, CASE WHEN new THEN 1 ELSE 0 END AS unread');
        $outgoing = Message::query()->where('user_id', $userId)->where('friend_id', '<>', $userId)
            ->selectRaw('friend_id AS peer_id, id, 0 AS unread');

        return Message::query()->fromSub($incoming->unionAll($outgoing), 'participants')
            ->selectRaw('peer_id, MAX(id) AS latest_id, SUM(unread) AS unread_count')
            ->groupBy('peer_id')->orderByDesc('latest_id')->toBase()->get();
    }

    public function getMessagesByIds(array $ids): Collection
    {
        return Message::whereKey($ids)->get()->keyBy('id');
    }

    public function getMessagesPage(int $currentUserId, int $friendId, ?int $beforeId, int $limit): array
    {
        $query = $this->conversationQuery($currentUserId, $friendId);
        if ($beforeId !== null) {
            $query->where('id', '<', $beforeId);
        }
        $messages = $query->orderByDesc('id')->limit($limit + 1)->get();
        $hasMore = $messages->count() > $limit;

        return [
            'messages' => $messages->take($limit)->reverse()->values(),
            'has_more' => $hasMore,
        ];
    }

    public function markConversationRead(int $userId, int $friendId): void
    {
        Message::where('friend_id', $userId)->where('user_id', $friendId)->where('new', true)
            ->update(['new' => false]);
    }

    public function getUnreadCount(int $userId): int
    {
        return Message::where('friend_id', $userId)->where('new', true)->count();
    }

    public function markRead(int $userId, int $senderId, array $messageIds): void
    {
        foreach (array_chunk($messageIds, 500) as $ids) {
            Message::where('friend_id', $userId)->where('user_id', $senderId)
                ->whereIntegerInRaw('id', $ids)->where('new', true)->update(['new' => false]);
        }
    }

    public function getMessages(int $currentUserId, int $friendId): Collection
    {
        return $this->conversationQuery($currentUserId, $friendId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    private function conversationQuery(int $currentUserId, int $friendId): Builder
    {
        return Message::with('user.profile')
            ->where(function (Builder $query) use ($currentUserId, $friendId) {
                $query->where(function (Builder $pair) use ($currentUserId, $friendId) {
                    $pair->where('user_id', $currentUserId)->where('friend_id', $friendId);
                })->orWhere(function (Builder $pair) use ($currentUserId, $friendId) {
                    $pair->where('user_id', $friendId)->where('friend_id', $currentUserId);
                });
            });
    }
}
