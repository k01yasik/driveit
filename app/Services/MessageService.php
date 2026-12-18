<?php

namespace App\Services;

use App\Events\MessageSaved;
use App\Message;
use App\Notifications\MessageReceived;
use App\Repositories\Interfaces\MessageRepositoryInterface;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Services\Interfaces\FriendServiceInterface;
use App\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Validation\ValidationException;

class MessageService
{
    public function __construct(
        private readonly MessageRepositoryInterface $messages,
        private readonly FriendServiceInterface $friends,
        private readonly UserRepositoryInterface $users,
    ) {
    }

    public function send(User $sender, int $recipientId, string $text): Message
    {
        abort_unless($this->friends->areFriends($sender->id, $recipientId), 403);

        $text = clean($text);
        $plainText = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match('/^[\s\p{Z}]*$/u', $plainText) === 1) {
            throw ValidationException::withMessages(['message' => __('Enter a message.')]);
        }

        $recipient = User::findOrFail($recipientId);
        $sender->loadMissing('profile');
        $message = $this->messages->add($sender->id, $recipientId, $text);
        MessageSaved::dispatch($message, $sender, $recipient);
        $recipient->notify(new MessageReceived($sender, $message));

        return $message;
    }

    public function getInbox(int $userId): array
    {
        $threads = $this->messages->getThreads($userId);
        foreach ($this->friends->getFriends($userId) as $friendship) {
            $threads[$friendship->user_id] ??= ['user' => $friendship->user, 'latest' => null, 'unread' => 0];
        }

        return $threads;
    }

    /**
     * Список диалогов постранично: сначала переписки (свежие сверху), затем друзья без сообщений.
     * Пользователи и последние сообщения догружаются только для текущей страницы.
     */
    public function paginateInbox(int $userId, int $perPage, int $page): LengthAwarePaginator
    {
        $summaries = $this->messages->getThreadSummaries($userId);
        $summaryByPeer = $summaries->keyBy('peer_id');

        $threadPeerIds = $summaries->pluck('peer_id')->map(fn ($id) => (int) $id)->all();
        $friendPeerIds = $this->friends->getFriends($userId)
            ->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        $peerIds = array_values(array_unique(array_merge($threadPeerIds, array_diff($friendPeerIds, $threadPeerIds))));

        $pagePeerIds = array_slice($peerIds, max(0, ($page - 1) * $perPage), $perPage);
        $users = $this->users->getUsersWithProfiles($pagePeerIds);
        $latestIds = [];
        foreach ($pagePeerIds as $peerId) {
            if (isset($summaryByPeer[$peerId])) {
                $latestIds[] = (int) $summaryByPeer[$peerId]->latest_id;
            }
        }
        $latest = $this->messages->getMessagesByIds($latestIds);

        $items = [];
        foreach ($pagePeerIds as $peerId) {
            $user = $users[$peerId] ?? null;
            if ($user === null) {
                continue;
            }
            $summary = $summaryByPeer[$peerId] ?? null;
            $items[] = [
                'user' => $user,
                'latest' => $summary ? ($latest[(int) $summary->latest_id] ?? null) : null,
                'unread' => $summary ? (int) $summary->unread_count : 0,
            ];
        }

        return new LengthAwarePaginator($items, count($peerIds), $perPage, $page, [
            'path' => Paginator::resolveCurrentPath(),
            'pageName' => 'page',
        ]);
    }

    public function getUnreadCount(int $userId): int
    {
        return $this->messages->getUnreadCount($userId);
    }

    public function markRead(int $userId, int $senderId, int $messageId): void
    {
        $this->messages->markRead($userId, $senderId, [$messageId]);
    }

    public function getConversation(int $currentUserId, int $friendId): array
    {
        $messages = $this->messages->getMessages($currentUserId, $friendId);
        $unread = $messages->where('user_id', $friendId)->where('new', true)->modelKeys();
        if ($unread !== []) {
            $this->messages->markRead($currentUserId, $friendId, $unread);
        }

        return $messages->toArray();
    }

    /**
     * Страница переписки: последние $limit сообщений (или до $beforeId) и признак, есть ли более ранние.
     * Открытие переписки помечает прочитанными все входящие от собеседника.
     *
     * @return array{messages: array, has_more: bool}
     */
    public function getConversationPage(int $currentUserId, int $friendId, ?int $beforeId = null, int $limit = 50): array
    {
        $page = $this->messages->getMessagesPage($currentUserId, $friendId, $beforeId, $limit);
        $this->messages->markConversationRead($currentUserId, $friendId);

        return [
            'messages' => $page['messages']->toArray(),
            'has_more' => $page['has_more'],
        ];
    }
}
