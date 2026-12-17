<?php

namespace App\Http\Middleware;

use Closure;
use App\Services\Interfaces\FriendServiceInterface;
use App\User;
use Illuminate\Support\Facades\Auth;

class PublicUser
{
    public function __construct(private readonly FriendServiceInterface $friends)
    {
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $username = $request->route('username');

        $userRequest = User::where('username', $username)->firstOrFail();

        $viewerId = (int) Auth::id();
        if ($userRequest->id !== $viewerId
            && !$userRequest->profile?->public
            && !$this->friends->areFriends($viewerId, $userRequest->id)) {
            abort(403, 'User profile is not public');
        }

        $request->attributes->set('profileUser', $userRequest);

        return $next($request);
    }
}
