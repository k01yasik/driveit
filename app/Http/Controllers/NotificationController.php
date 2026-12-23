<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\NotificationService;
use App\Services\SeoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Уведомления пользователя: список в профиле, полный текст и «прочитать все».
 */
class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly SeoService $seoService,
    ) {
    }

    public function index(Request $request, string $username): View
    {
        $seo = $this->seoService->getSeoData($request, $username);

        return view('user.notifications.index', [
            'seo' => $seo,
            'username' => $username,
            'notifications' => $this->notifications->paginate($request->user()),
            'unread' => $this->notifications->unreadCount($request->user()),
        ]);
    }

    public function show(Request $request, string $username, string $notification): View
    {
        $item = $this->notifications->findForUser($request->user(), $notification);
        $seo = $this->seoService->getSeoData($request, $username);

        // Переход по уведомлению и есть отметка «прочитано».
        $this->notifications->markRead($item);

        return view('user.notifications.show', [
            'seo' => $seo,
            'username' => $username,
            'notification' => $item,
        ]);
    }

    public function readAll(Request $request, string $username): RedirectResponse
    {
        $this->notifications->markAllRead($request->user());

        // Форма в шапке отправляется с главной — возвращаем пользователя туда, откуда пришёл.
        return redirect()->back(302, [], route('user.notifications', ['username' => $request->user()->username]));
    }
}
