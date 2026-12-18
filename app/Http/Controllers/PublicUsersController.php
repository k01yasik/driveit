<?php

namespace App\Http\Controllers;

use App\Http\Requests\FriendRequestRequest;
use App\Services\FriendCardPresenter;
use App\Services\Interfaces\FriendServiceInterface;
use App\Services\SeoService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PublicUsersController extends Controller
{
    /** Сколько пользователей показывать на странице каталога. */
    private const PER_PAGE = 20;

    private const TABS = ['all', 'friends', 'requests'];

    public function __construct(
        private SeoService $seoService,
        private FriendServiceInterface $friendService,
        private UserService $userService,
        private FriendCardPresenter $friendCards
    ) {
    }

    public function index(Request $request, string $username)
    {
        $userId = Auth::id();
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $tab = (string) $request->query('tab', 'all');
        if (!in_array($tab, self::TABS, true)) {
            $tab = 'all';
        }
        $page = max(1, (int) $request->query('page', 1));

        $paginator = $this->userService
            ->paginatePublicUsers($userId, $tab, $q, self::PER_PAGE, $page)
            ->withQueryString();
        // profiles — массив профилей текущей страницы (как и раньше), people — готовые карточки.
        $profiles = $paginator->getCollection()->toArray();
        $status = $this->friendService->getDirectoryStatus($userId);
        $people = array_map(fn (array $profile): array => [
            'person' => $this->friendCards->profileRow($profile),
            'relation' => $this->relation((int) $profile['user_id'], $status),
        ], $profiles);

        return view('user.public', [
            'seo' => $this->seoService->getSeoData($request),
            'profiles' => $profiles,
            'people' => $people,
            'paginator' => $paginator,
            'q' => $q,
            'tab' => $tab,
            'counts' => [
                'all' => $this->userService->countPublicUsers($userId, 'all', $q),
                'friends' => $this->userService->countPublicUsers($userId, 'friends', $q),
                'requests' => $this->userService->countPublicUsers($userId, 'requests', $q),
            ],
            ...$status,
        ]);
    }

    public function store(FriendRequestRequest $request)
    {
        $this->friendService->sendFriendRequest($request->user()->id, $request->validated('friend_id'));

        return response()->json(['status' => 'success']);
    }

    /** @param array{confirmedFriends: list<int>, incomingFriends: list<int>, requestedFriends: list<int>} $status */
    private function relation(int $profileUserId, array $status): string
    {
        if (in_array($profileUserId, $status['confirmedFriends'], true)) {
            return 'friends';
        }
        if (in_array($profileUserId, $status['requestedFriends'], true)) {
            return in_array($profileUserId, $status['incomingFriends'], true) ? 'incoming' : 'outgoing';
        }

        return 'none';
    }
}
