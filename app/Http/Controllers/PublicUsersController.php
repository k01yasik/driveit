<?php

namespace App\Http\Controllers;

use App\Http\Requests\FriendRequestRequest;
use App\Services\Interfaces\FriendServiceInterface;
use App\Services\SeoService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PublicUsersController extends Controller
{
    public function __construct(
        private SeoService $seoService,
        private FriendServiceInterface $friendService,
        private UserService $userService
    ) {
    }

    public function index(Request $request, string $username)
    {
        $userId = Auth::id();

        return view('user.public', [
            'seo' => $this->seoService->getSeoData($request),
            'profiles' => $this->userService->getAllPublicUsers($userId),
            ...$this->friendService->getDirectoryStatus($userId),
        ]);
    }

    public function store(FriendRequestRequest $request)
    {
        $this->friendService->sendFriendRequest($request->user()->id, $request->validated('friend_id'));

        return response()->json(['status' => 'success']);
    }
}
