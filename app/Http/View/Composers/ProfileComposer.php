<?php


namespace App\Http\View\Composers;

use App\MaintenanceReminder;
use App\Services\Interfaces\FriendServiceInterface;
use App\Services\MessageService;
use App\Services\NotificationService;
use App\Services\UserService;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class ProfileComposer
{
    protected UserService $userService;
    protected FriendServiceInterface $friendService;

    public function __construct(UserService $userService,
                                FriendServiceInterface $friendService,
                                private MessageService $messageService,
                                private NotificationService $notificationService)
    {
        $this->userService = $userService;
        $this->friendService = $friendService;
    }

    public function compose(View $view)
    {
        $request = request();
        $user = $view->getData()['user']
            ?? $request->attributes->get('profileUser')?->loadMissing('profile')->toArray()
            ?? $this->userService->getMessageUser($request->route('username'));

        $currentUserId = Auth::id();

        $currentUserProfile = $user['id'] === $currentUserId;

        $friendRequestCount = $currentUserProfile
            ? $this->friendService->getPendingRequestsCount($currentUserId)
            : 0;
        $view->with('user', $user)
            ->with('currentUserProfile', $currentUserProfile)
            ->with('friendRequestCount', $friendRequestCount)
            ->with('unreadMessageCount', $currentUserProfile ? $this->messageService->getUnreadCount($currentUserId) : 0)
            ->with('unreadNotificationCount', $currentUserProfile && Auth::user()
                ? $this->notificationService->unreadCount(Auth::user())
                : 0)
            ->with('dueMaintenanceCount', $currentUserProfile
                ? ($view->getData()['dueMaintenanceCount'] ?? MaintenanceReminder::forOwner($currentUserId)->due()->count())
                : 0);
    }
}
