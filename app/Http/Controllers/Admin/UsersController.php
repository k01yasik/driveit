<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SeoService;
use App\Services\UserService;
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
        $users = $this->userService->{$method}();
        $activeItem = $this->seoService->getRouteName($request);

        return view('admin.users.index', compact('seo', 'user', 'users', 'activeItem'));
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
