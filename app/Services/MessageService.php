<?php

namespace App\Services;

use App\Events\MessageSaved;
use App\Message;
use App\Notifications\MessageReceived;
use App\Repositories\Interfaces\MessageRepositoryInterface;
use App\Services\Interfaces\FriendServiceInterface;
use App\User;
use Illuminate\Validation\ValidationException;

class MessageService
{
    public function __construct(
        private readonly MessageRepositoryInterface $messages,
        private readonly FriendServiceInterface $friends,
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
}
