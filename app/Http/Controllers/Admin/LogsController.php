<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\ModerationLog;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LogsController extends Controller
{
    public function __construct(private readonly UserService $userService)
    {
    }

    public function index(Request $request): View
    {
        $action = trim((string) $request->query('action', ''));
        $moderatorId = max(0, (int) $request->query('moderator', 0));

        $query = ModerationLog::query()->with('moderator.profile')->orderByDesc('id');
        if ($action !== '') {
            $query->where('action', 'like', '%' . $action . '%');
        }
        if ($moderatorId > 0) {
            $query->where('moderator_id', $moderatorId);
        }

        $logs = $query->paginate(30)->withQueryString();
        $moderators = \App\User::query()
            ->whereHas('roles', fn ($roles) => $roles->whereIn('name', ['admin', 'moderator']))
            ->orderBy('username')
            ->get();

        return view('admin.logs.index', [
            'logs' => $logs,
            'moderators' => $moderators,
            'action' => $action,
            'moderatorId' => $moderatorId,
            'seo' => ['title' => 'Журнал действий', 'description' => 'Действия администраторов и модераторов'],
            'user' => $this->userService->getCurrentUserWithProfile(Auth::id()),
            'activeItem' => 'admin.logs',
        ]);
    }
}
