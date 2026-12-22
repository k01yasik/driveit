<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RipService;
use App\Services\SeoService;
use App\Services\UserService;
use App\Support\AdminQuery;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UsersController extends Controller
{
    private const SORTS = ['activity_desc', 'activity_asc', 'registered_desc', 'registered_asc', 'posts_desc'];

    private const ROLES = [
        'admin' => 'Администратор',
        'moderator' => 'Модератор',
        'user' => 'Участник',
    ];

    private const TABS = [
        'all' => ['route' => 'admin.users', 'method' => 'index'],
        'verified' => ['route' => 'admin.verified', 'method' => 'verified'],
        'unverified' => ['route' => 'admin.unverified', 'method' => 'unverified'],
        'banned' => ['route' => 'admin.banned', 'method' => 'banned'],
    ];

    public function __construct(
        private SeoService $seoService,
        private UserService $userService,
    ) {}

    public function index(Request $request)
    {
        return $this->list($request, 'all');
    }

    public function verified(Request $request)
    {
        return $this->list($request, 'verified');
    }

    public function unverified(Request $request)
    {
        return $this->list($request, 'unverified');
    }

    public function banned(Request $request)
    {
        return $this->list($request, 'banned');
    }

    /**
     * Массовая блокировка и разблокировка выбранных пользователей.
     * Собственный аккаунт и администраторы пропускаются.
     */
    public function bulk(Request $request, RipService $ripService)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'min:1'],
            'action' => ['required', 'string', 'in:ban,unban'],
        ]);

        $updated = 0;
        $users = User::query()->with(['rip', 'roles'])->whereIn('id', $data['ids'])->get();

        foreach ($users as $user) {
            if ($user->id === Auth::id() || $user->hasRole('admin')) {
                continue;
            }

            if ($data['action'] === 'ban' && $user->rip === null) {
                $ripService->store($user->id);
                $updated++;
            } elseif ($data['action'] === 'unban' && $user->rip !== null) {
                $ripService->delete($user->id);
                $updated++;
            }
        }

        return back()->with('admin_status', 'Обновлено пользователей: ' . $updated);
    }

    private function list(Request $request, string $tab)
    {
        $seo = $this->seoService->getSeoData($request);
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());

        $filters = AdminQuery::only($request, ['q', 'role', 'period', 'sort']);
        $q = $filters['q'] ?? '';
        $role = in_array($filters['role'] ?? '', array_keys(self::ROLES), true) ? $filters['role'] : '';
        $period = AdminQuery::normalizePeriod($filters['period'] ?? '');
        $sort = in_array($filters['sort'] ?? '', self::SORTS, true) ? $filters['sort'] : '';

        $base = User::query();
        if ($q !== '') {
            $base->where(function (Builder $where) use ($q): void {
                $where->where('username', 'like', '%' . $q . '%')
                    ->orWhere('email', 'like', '%' . $q . '%')
                    ->orWhereHas('profile', function (Builder $profile) use ($q): void {
                        $profile->where('first_name', 'like', '%' . $q . '%')
                            ->orWhere('last_name', 'like', '%' . $q . '%');
                    });
            });
        }
        if ($role !== '') {
            match ($role) {
                'admin' => $base->whereHas('roles', fn (Builder $roles) => $roles->where('name', 'admin')),
                'moderator' => $base->whereHas('roles', fn (Builder $roles) => $roles->where('name', 'moderator')),
                'user' => $base->whereDoesntHave('roles', fn (Builder $roles) => $roles->whereIn('name', ['admin', 'moderator'])),
            };
        }
        AdminQuery::applyPeriod($base, 'created_at', $period);

        $counts = [
            'all' => (clone $base)->count(),
            'verified' => (clone $base)->whereNotNull('email_verified_at')->whereDoesntHave('rip')->count(),
            'unverified' => (clone $base)->whereNull('email_verified_at')->count(),
            'banned' => (clone $base)->whereHas('rip')->count(),
        ];

        $query = (clone $base)->with(['profile', 'rip', 'roles'])->withCount(['posts', 'comments']);
        match ($tab) {
            'verified' => $query->whereNotNull('email_verified_at')->whereDoesntHave('rip'),
            'unverified' => $query->whereNull('email_verified_at'),
            'banned' => $query->whereHas('rip'),
            default => null,
        };
        $this->applySort($query, $sort);

        $page = max(1, (int) $request->query('page', 1));
        $users = $query->paginate(8, ['*'], 'page', $page);
        if ($users->total() > 0 && $users->currentPage() > $users->lastPage()) {
            abort(404);
        }

        $activeItem = $this->seoService->getRouteName($request);
        $listRoute = self::TABS[$tab]['route'];

        $params = array_filter([
            'q' => $q,
            'role' => $role,
            'period' => $period,
            'sort' => $filters['sort'] ?? '',
        ], static fn ($value): bool => $value !== '' && $value !== null);

        $pageUrlPattern = AdminQuery::pagePattern(route($listRoute), $params);
        $firstPageUrl = AdminQuery::url(route($listRoute), $params);
        $sortUrls = [
            'activity' => AdminQuery::sortUrl(route($listRoute), $params, $sort === 'activity_asc' ? 'activity_desc' : 'activity_asc'),
            'registered' => AdminQuery::sortUrl(route($listRoute), $params, $sort === 'registered_asc' ? 'registered_desc' : 'registered_asc'),
            'posts' => AdminQuery::sortUrl(route($listRoute), $params, 'posts_desc'),
        ];
        $roleOptions = self::ROLES;
        $periodOptions = AdminQuery::periodOptions();
        $hasFilters = $q !== '' || $role !== '' || $period !== '';
        $resetUrl = route($listRoute);

        return view('admin.users.index', compact(
            'seo',
            'user',
            'users',
            'activeItem',
            'counts',
            'listRoute',
            'pageUrlPattern',
            'firstPageUrl',
            'sortUrls',
            'roleOptions',
            'periodOptions',
            'q',
            'role',
            'period',
            'sort',
            'hasFilters',
            'resetUrl',
        ));
    }

    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'activity_desc' => $query->orderByRaw('COALESCE(last_seen_at, updated_at) DESC')->orderByDesc('id'),
            'activity_asc' => $query->orderByRaw('COALESCE(last_seen_at, updated_at) ASC')->orderBy('id'),
            'registered_desc' => $query->orderByDesc('created_at')->orderByDesc('id'),
            'registered_asc' => $query->orderBy('created_at')->orderBy('id'),
            'posts_desc' => $query->orderByDesc('posts_count')->orderByDesc('id'),
            default => $query->orderBy('id'),
        };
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
