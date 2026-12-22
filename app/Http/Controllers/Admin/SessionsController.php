<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ModerationLogService;
use App\Services\SessionsService;
use App\Services\UserService;
use App\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SessionsController extends Controller
{
    public function __construct(
        private readonly SessionsService $sessions,
        private readonly ModerationLogService $logs,
        private readonly UserService $userService,
    ) {
    }

    public function index(Request $request): View
    {
        $sessions = $this->sessions->all();
        $users = User::query()->whereIn('id', array_unique(array_column($sessions, 'user_id')))->get()->keyBy('id');

        return view('admin.sessions.index', [
            'sessions' => $sessions,
            'users' => $users,
            'seo' => ['title' => 'Активные сеансы', 'description' => 'Управление авторизациями пользователей'],
            'user' => $this->userService->getCurrentUserWithProfile(Auth::id()),
            'activeItem' => 'admin.sessions',
        ]);
    }

    public function destroy(Request $request, string $session): RedirectResponse
    {
        $target = collect($this->sessions->all())->firstWhere('id', $session);
        $owner = $target ? User::query()->find($target['user_id']) : null;
        $destroyed = $this->sessions->destroy($session);

        if ($destroyed) {
            $this->logs->log('session.terminated', $owner, Auth::user(), ['session' => substr($session, 0, 12)]);
        }

        return redirect()->route('admin.sessions')->with('admin_status', $destroyed ? 'Сеанс завершён.' : 'Сеанс не найден.');
    }

    public function destroyUser(Request $request, string $username): RedirectResponse
    {
        $target = User::query()->where('username', $username)->firstOrFail();
        if ($target->id === Auth::id()) {
            return back()->withErrors(['session' => 'Нельзя завершить собственный текущий сеанс из этого действия.']);
        }
        $count = $this->sessions->destroyUserSessions($target->id);
        $this->logs->log('session.user_terminated', $target, Auth::user(), ['count' => $count]);

        return back()->with('admin_status', 'Завершено сеансов: ' . $count);
    }
}
