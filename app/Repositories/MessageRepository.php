<?php

namespace App\Repositories;

use App\Repositories\Interfaces\MessageRepositoryInterface;
use App\Message;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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
        $incoming = Message::query()->where('friend_id', $userId)
            ->selectRaw('user_id AS peer_id, id, CASE WHEN new THEN 1 ELSE 0 END AS unread');
        $outgoing = Message::query()->where('user_id', $userId)->where('friend_id', '<>', $userId)
            ->selectRaw('friend_id AS peer_id, id, 0 AS unread');

        $summaries = Message::query()->fromSub($incoming->unionAll($outgoing), 'participants')
            ->selectRaw('peer_id, MAX(id) AS latest_id, SUM(unread) AS unread_count')
            ->groupBy('peer_id')->orderByDesc('latest_id')->toBase()->get();
        $peers = User::with('profile')->whereKey($summaries->pluck('peer_id')->all())->get()->keyBy('id');
        $latest = Message::whereKey($summaries->pluck('latest_id')->all())->get()->keyBy('id');

        return $summaries->mapWithKeys(fn ($summary) => [$summary->peer_id => [
            'user' => $peers[$summary->peer_id],
            'latest' => $latest[$summary->latest_id],
            'unread' => (int) $summary->unread_count,
        ]])->all();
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
        return Message::with('user.profile')
            ->where(function (Builder $query) use ($currentUserId, $friendId) {
                $query->where('user_id', $currentUserId)
                    ->where('friend_id', $friendId);
            })
            ->orWhere(function (Builder $query) use ($currentUserId, $friendId) {
                $query->where('user_id', $friendId)
                    ->where('friend_id', $currentUserId);
            })
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }
}
