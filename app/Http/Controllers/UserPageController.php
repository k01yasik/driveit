<?php

namespace App\Http\Controllers;

use App\Services\UserService;
use App\Services\AvatarUploadService;
use App\Services\Interfaces\FriendServiceInterface;
use App\Services\MessageService;
use App\Services\PostService;
use App\Services\ProfilePageService;
use App\Services\SeoService;
use App\Services\ProfileService;
use App\Services\SortService\PostOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UserPageController extends Controller
{
    /** @var array<string, PostOrder|null> */
    private const SORTS = [
        'newest' => null,
        'views' => PostOrder::Views,
        'likes' => PostOrder::Rating,
        'comments' => PostOrder::Comments,
    ];

    /** Диалогов на странице списка сообщений. */
    private const DIALOGS_PER_PAGE = 20;

    /** Друзей и заявок на странице списка: остальное — постранично. */
    private const FRIENDS_PER_PAGE = 20;

    public function __construct(
        private SeoService $seoService,
        private UserService $userService,
        private FriendServiceInterface $friendService,
        private MessageService $messageService,
        private ProfileService $profileService,
        private ProfilePageService $profilePageService,
        private PostService $postService,
        private AvatarUploadService $coverUploads,
    ) {}

    public function index(Request $request, string $username)
    {
        $seo = $this->seoService->forProfile($username, $this->seoService->getSeoData($request));
        $profileUser = $request->attributes->get('profileUser');
        $sort = (string) $request->query('sort', 'newest');
        if (!array_key_exists($sort, self::SORTS)) {
            $sort = 'newest';
        }
        $page = max(1, (int) $request->query('page', 1));
        $posts = $this->postService->paginateUserPosts($profileUser->id, self::SORTS[$sort], $page);

        return view('user.profile', [
            'seo' => $seo,
            'profile' => $this->profilePageService->build($profileUser, $request->user()?->id),
            'posts' => $posts,
            'sort' => $sort,
            'active' => 'profile',
            'hideHero' => true,
        ]);
    }

    public function requests(Request $request, string $username)
    {
        $seo = $this->seoService->getSeoData($request);
        $userId = $request->user()->id;
        $page = max(1, (int) $request->query('page', 1));

        $friendRequests = $this->friendService->paginatePendingRequests($userId, self::FRIENDS_PER_PAGE, $page)->withQueryString();
        $outgoingRequests = $this->friendService->paginateOutgoingRequests($userId, self::FRIENDS_PER_PAGE, $page)->withQueryString();

        $tab = $request->query('tab');
        if (!in_array($tab, ['incoming', 'outgoing'], true)) {
            $tab = $friendRequests->total() === 0 && $outgoingRequests->total() > 0 ? 'outgoing' : 'incoming';
        }

        return view('user.requests', compact('seo', 'tab', 'friendRequests', 'outgoingRequests'));
    }

    public function dismissRequest(Request $request, string $username, int $id)
    {
        $data = $request->validate(['outgoing' => 'required|boolean']);
        $this->friendService->dismissRequest(Auth::id(), $id, (bool) $data['outgoing']);

        return $request->expectsJson()
            ? response()->noContent()
            : redirect()->route('user.requests', $username);
    }

    public function removeFriend(Request $request, string $username, int $id)
    {
        $this->friendService->removeFriend(Auth::id(), $id);

        return $request->expectsJson()
            ? response()->noContent()
            : redirect()->route('user.friends', $username);
    }

    public function settings(Request $request, string $username)
    {
        $seo = $this->seoService->getSeoData($request, $username);
        $user = $request->user();
        if (!$user->profile) {
            $user->setRelation('profile', $this->profileService->initialize($user));
        }
        $albums = $user->albums()
            ->whereRaw('LOWER(name) <> ?', [\App\Album::POSTS_NAME])
            ->orderBy('name')
            ->get(['id', 'name']);
        $cars = $user->cars()->with('album')->orderBy('id')->get();

        return view('user.settings', compact('seo', 'albums', 'cars'));
    }

    public function updateNotifications(Request $request, string $username)
    {
        $user = $request->user();
        $events = ['member_comment', 'member_reply', 'member_mention', 'member_subscriber'];
        $prefs = [];
        foreach ($events as $event) {
            $prefs[$event] = [
                'site' => $request->boolean("prefs.$event.site"),
                'mail' => $request->boolean("prefs.$event.mail"),
            ];
        }
        $user->forceFill(['notification_preferences' => $prefs])->save();

        return redirect()->route('user.settings', $username)->with('notificationsSaved', true);
    }

    public function updateSettings(Request $request, string $username)
    {
        $validated = $request->validate(['public' => 'required|boolean']);
        $this->profileService->updateVisibility($request->user()->id, (bool) $validated['public']);

        return redirect()->route('user.settings', $username)->with('visibilitySaved', true);
    }

    public function updateProfile(Request $request, string $username)
    {
        $data = $request->validate([
            'first_name' => 'present|nullable|string|max:100',
            'last_name' => 'present|nullable|string|max:100',
            'city' => 'present|nullable|string|max:100',
            'about' => 'present|nullable|string|max:2000',
            'interests' => 'sometimes|nullable|string|max:500',
            'favorite_car' => 'sometimes|nullable|string|max:100',
            'vk_url' => 'sometimes|nullable|url:http,https|max:255',
            'telegram_url' => 'sometimes|nullable|url:http,https|max:255',
            'youtube_url' => 'sometimes|nullable|url:http,https|max:255',
        ]);

        $this->profileService->updateDetails($request->user()->id, $data);

        return redirect()->route('user.settings', $username)->with('profileSaved', true);
    }

    public function uploadCover(Request $request, string $username)
    {
        $request->validate(['cover_upload' => 'required|image|max:8000']);

        $this->coverUploads->uploadCover($request->user()->id, $request->file('cover_upload'));

        return redirect()->route('user.profile', $username);
    }

    public function addCar(Request $request, string $username)
    {
        $data = $this->validateCar($request);
        $data['is_primary'] = $request->boolean('is_primary');
        $car = $request->user()->cars()->create($data);
        $this->promotePrimaryCar($request, $car);

        return redirect()->route('user.settings', $username);
    }

    public function updateCar(Request $request, string $username, int $car)
    {
        $car = $request->user()->cars()->findOrFail($car);
        $data = $this->validateCar($request);
        $data['is_primary'] = $request->boolean('is_primary');
        $car->update($data);
        $this->promotePrimaryCar($request, $car);

        return redirect()->route('user.settings', $username);
    }

    private function promotePrimaryCar(Request $request, \App\Car $car): void
    {
        if ($car->is_primary) {
            $request->user()->cars()->whereKeyNot($car->id)->update(['is_primary' => false]);
        }
    }

    public function removeCar(Request $request, string $username, int $car)
    {
        $request->user()->cars()->findOrFail($car)->delete();

        return redirect()->route('user.settings', $username);
    }

    public function friends(Request $request, string $username)
    {
        $seo = $this->seoService->getSeoData($request, $username);
        $page = max(1, (int) $request->query('page', 1));
        $friendList = $this->friendService
            ->paginateFriends($request->attributes->get('profileUser')->id, self::FRIENDS_PER_PAGE, $page)
            ->withQueryString();

        return view('user.friends', compact('seo', 'friendList'));
    }

    public function messages(Request $request, string $username)
    {
        $seo = $this->seoService->getSeoData($request, $username);
        $page = max(1, (int) $request->query('page', 1));
        $threads = $this->messageService->paginateInbox(Auth::id(), self::DIALOGS_PER_PAGE, $page)->withQueryString();

        return view('user.messages', compact('seo', 'threads'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer|exists:users,id|not_in:'.Auth::id(),
            'redirect_to' => 'nullable|string|in:requests,profile',
            'profile_username' => 'nullable|string|exists:users,username',
        ]);
        $user = Auth::user();

        $this->friendService->acceptFriendRequest($validated['id'], $user->id);

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        if (($validated['redirect_to'] ?? null) === 'profile' && isset($validated['profile_username'])) {
            return redirect()->route('user.profile', $validated['profile_username']);
        }

        return redirect()->route('user.requests', $user->username);
    }

    public function readMessage(Request $request, string $username, string $friend)
    {
        $validated = $request->validate(['id' => 'required|integer|min:1']);
        $sender = $this->userService->getMessageUser($friend);
        $this->messageService->markRead(Auth::id(), $sender['id'], $validated['id']);

        return response()->noContent();
    }

    public function friendMessages(Request $request, string $username, string $friendUsername)
    {
        $viewerId = Auth::id();
        $friend = $this->userService->getMessageUser($friendUsername);
        abort_if((int) $friend['id'] === (int) $viewerId, 404);
        $seo = $this->seoService->getSeoData($request, $friendUsername);

        $before = $request->query('before');
        $beforeId = is_numeric($before) && (int) $before > 0 ? (int) $before : null;
        $conversation = $this->messageService->getConversationPage($viewerId, (int) $friend['id'], $beforeId);

        // Время показываем в часовом поясе приложения (Europe/Moscow) и по-русски.
        $timezone = config('app.timezone');
        $messages = array_map(function (array $message) use ($timezone): array {
            $created = \Illuminate\Support\Carbon::parse($message['created_at'])->timezone($timezone);
            $message['time_iso'] = $created->toIso8601String();
            $message['time_label'] = $created->isToday()
                ? $created->format('H:i')
                : ($created->isCurrentYear()
                    ? $created->locale('ru')->isoFormat('D MMMM, HH:mm')
                    : $created->locale('ru')->isoFormat('D MMMM YYYY, HH:mm'));

            return $message;
        }, $conversation['messages']);

        return view('user.friendmessages', [
            'seo' => $seo,
            'friend' => $friend,
            'type' => 'post',
            'canSendMessages' => $this->friendService->areFriends($viewerId, (int) $friend['id']),
            'relationship' => $this->friendService->relationship($viewerId, (int) $friend['id']),
            'messages' => $messages,
            'messagesCount' => count($messages),
            'hasMore' => $conversation['has_more'],
            'oldestId' => $messages[0]['id'] ?? null,
        ]);
    }

    private function validateCar(Request $request): array
    {
        return $request->validate([
            'make' => 'required|string|max:100',
            'model' => 'required|string|max:100',
            'year' => 'nullable|integer|min:1886|max:'.(now()->year + 1),
            'body' => 'nullable|string|max:50',
            'engine_volume' => 'nullable|numeric|min:0.5|max:20',
            'power_hp' => 'nullable|integer|min:1|max:2000',
            'is_primary' => 'nullable|boolean',
            'album_id' => ['nullable', 'integer', Rule::exists('albums', 'id')->where('user_id', $request->user()->id)],
        ]);
    }

}
