<?php

namespace App\Events;

use App\Message;
use App\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSaved implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public User $recipient;
    public User $sender;
    public string $senderProfileUrl;
    public string $formattedCreatedAt;
    public string $messageText;
    public int $messageId = 0;

    public function __construct(Message $message, User $sender, User $recipient)
    {
        $this->recipient = $recipient;
        $this->sender = $sender;
        $this->senderProfileUrl = route('user.profile', ['username' => $sender->username]);
        $this->formattedCreatedAt = $message->created_at->toDateTimeString();
        $this->messageText = $message->text;
        $this->messageId = $message->id;
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('user.'.$this->recipient->id);
    }

    public function broadcastWith(): array
    {
        return [
            'sender' => [
                'id' => $this->sender->id,
                'username' => $this->sender->username,
                'profile_url' => $this->senderProfileUrl,
                'avatar' => $this->sender->profile?->avatar,
            ],
            'message' => [
                'id' => $this->messageId,
                'text' => $this->messageText,
                'created_at' => $this->formattedCreatedAt,
            ],
        ];
    }
}
