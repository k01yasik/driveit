<?php

namespace App\Http\Controllers;

use App\Http\Requests\MessageRequest;
use App\Services\MessageService;

class MessageController extends Controller
{
    public function __construct(private readonly MessageService $messages)
    {
    }

    public function store(MessageRequest $request): array
    {
        $user = $request->user();
        $message = $this->messages->send($user, $request->validated('friend_id'), $request->validated('message'));

        return [
            'username' => $user->username,
            'url' => route('user.profile', ['username' => $user->username]),
            'avatar' => $user->profile?->avatar,
            'time' => $message->created_at->locale('ru')->isoFormat('D MMMM, YYYY HH:mm'),
            'text' => $message->text,
        ];
    }
}
