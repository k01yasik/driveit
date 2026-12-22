<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SeoService;
use App\Services\UserService;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UsersController extends Controller
{
    public function __construct(
        private SeoService $seoService,
        private UserService $userService,
    ) {}

    public function index(Request $request)
    {
        return $this->list($request, 'admin.users', 'getAllUsers');
    }

    public function verified(Request $request)
    {
        return $this->list($request, 'admin.verified', 'getVerifiedUsers');
    }

    public function unverified(Request $request)
    {
        return $this->list($request, 'admin.unverified', 'getUnverifiedUsers');
    }

    public function banned(Request $request)
    {
        return $this->list($request, 'admin.banned', 'getBannedUsers');
    }

    private function list(Request $request, string $routeName, string $method)
    {
        $seo = $this->seoService->getSeoData($request);
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());

        $query = User::with(['profile', 'rip', 'roles'])->withCount(['posts', 'comments']);
        $query = match ($method) {
            'getVerifiedUsers' => $query->whereNotNull('email_verified_at')->whereDoesntHave('rip'),
            'getUnverifiedUsers' => $query->whereNull('email_verified_at'),
            'getBannedUsers' => $query->whereHas('rip'),
            default => $query,
        };
        $page = max(1, (int) $request->query('page', 1));
        $users = $query->orderBy('id')->paginate(8, ['*'], 'page', $page);
        if ($users->total() > 0 && $users->currentPage() > $users->lastPage()) {
            abort(404);
        }

        $counts = [
            'all' => User::count(),
            'verified' => User::whereNotNull('email_verified_at')->whereDoesntHave('rip')->count(),
            'unverified' => User::whereNull('email_verified_at')->count(),
            'banned' => User::whereHas('rip')->count(),
        ];

        $activeItem = $this->seoService->getRouteName($request);

        $listRoute = match ($method) {
            'getVerifiedUsers' => 'admin.verified',
            'getUnverifiedUsers' => 'admin.unverified',
            'getBannedUsers' => 'admin.banned',
            default => 'admin.users',
        };
        $pageUrlPattern = route($listRoute) . '?page={page}';

        return view('admin.users.index', compact('seo', 'user', 'users', 'activeItem', 'counts', 'listRoute', 'pageUrlPattern'));
    }

    public function show(Request $request, $username)
    {
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $data = $this->userService->getUserByUsername($username);

        $seo = [
            'title' => 'Информация о пользователе ' . $data['username'],
            'description' => 'Информация о пользователе ' . $data['username'],
        ];

        return view('admin.user.show', compact('seo', 'user', 'data'));
    }

    public function delete(Request $request, $username)
    {
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $data = $this->userService->getUserByUsername($username);

        $seo = [
            'title' => 'Удаление пользователя ' . $data['username'],
            'description' => 'Удаление пользователя ' . $data['username'],
        ];

        return view('admin.user.delete', compact('seo', 'user', 'data'));
    }
}