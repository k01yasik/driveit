<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ModerationLogService;
use App\Services\ProfileService;
use App\Services\RipService;
use App\Services\SeoService;
use App\Services\SessionsService;
use App\Services\UserService;
use App\Support\AdminQuery;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
        private ModerationLogService $logs,
        private SessionsService $sessions,
        private ProfileService $profiles,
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

    public function create(Request $request)
    {
        return view('admin.users.create', [
            'seo' => ['title' => 'Новый пользователь', 'description' => 'Создание пользователя'],
            'user' => $this->userService->getCurrentUserWithProfile(Auth::id()),
            'roleOptions' => self::ROLES,
            'activeItem' => 'admin.users',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'email_verified' => ['nullable', 'boolean'],
        ]);

        $created = User::query()->create([
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
        if ($request->boolean('email_verified')) {
            $created->forceFill(['email_verified_at' => now()])->save();
        }
        $this->profiles->initialize($created);
        if ($data['role'] !== 'user') {
            $created->assignRole($data['role']);
        }
        $this->logs->log('user.created', $created, Auth::user(), ['role' => $data['role']]);

        return redirect()->route('admin.users')->with('admin_status', 'Пользователь создан.');
    }

    public function edit(Request $request, string $username)
    {
        $target = User::query()->with(['profile', 'roles', 'rip'])->where('username', $username)->firstOrFail();
        $history = \App\ModerationLog::query()->with('moderator')
            ->where('subject_type', $target->getMorphClass())
            ->where('subject_id', $target->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('admin.users.edit', [
            'seo' => ['title' => 'Редактирование пользователя ' . $target->username, 'description' => ''],
            'user' => $this->userService->getCurrentUserWithProfile(Auth::id()),
            'target' => $target,
            'roleOptions' => self::ROLES,
            'sessions' => $this->sessions->forUser($target->id),
            'history' => $history,
            'activeItem' => 'admin.users',
        ]);
    }

    public function update(Request $request, string $username): RedirectResponse
    {
        $target = User::query()->where('username', $username)->firstOrFail();

        $data = $request->validate([
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($target->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target->id)],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'password' => ['nullable', 'string', 'min:8'],
            'unban' => ['nullable', 'boolean'],
            'email_verified' => ['nullable', 'boolean'],
        ]);

        $target->fill([
            'username' => $data['username'],
            'email' => $data['email'],
        ]);
        if (! empty($data['password'])) {
            $target->password = Hash::make($data['password']);
        }
        if ((bool) ($data['email_verified'] ?? false) && $target->email_verified_at === null) {
            $target->email_verified_at = now();
        }
        $target->save();

        $currentRole = $target->getRoleNames()->first() ?: 'user';
        if ($currentRole !== $data['role']) {
            if ((int) $target->id === (int) Auth::id() && $data['role'] !== 'admin') {
                throw ValidationException::withMessages(['role' => 'Нельзя снять роль администратора с себя.']);
            }
            if ($currentRole === 'admin' && $data['role'] !== 'admin'
                && User::query()->role('admin')->count() <= 1) {
                throw ValidationException::withMessages(['role' => 'Нельзя снять роль с последнего администратора.']);
            }
            $target->syncRoles($data['role'] === 'user' ? [] : [$data['role']]);
            $this->logs->log('user.role_changed', $target, Auth::user(), ['from' => $currentRole, 'to' => $data['role']]);
        }

        if (($data['unban'] ?? false) && $target->rip !== null) {
            $target->rip()->delete();
            $this->logs->log('user.unban', $target, Auth::user());
        }

        $this->logs->log('user.updated', $target, Auth::user(), ['email' => $target->email]);

        return redirect()->route('admin.user.edit', ['username' => $target->username])
            ->with('admin_status', 'Пользователь сохранён.');
    }

    public function destroy(string $username): RedirectResponse
    {
        $target = User::query()->where('username', $username)->firstOrFail();

        if ((int) $target->id === (int) Auth::id()) {
            return back()->withErrors(['user' => 'Нельзя удалить собственный аккаунт.']);
        }
        if ($target->hasRole('admin') && User::query()->role('admin')->count() <= 1) {
            return back()->withErrors(['user' => 'Нельзя удалить последнего администратора.']);
        }

        DB::transaction(function () use ($target): void {
            if (Schema::hasTable('friends')) {
                DB::table('friends')->where('user_id', $target->id)->orWhere('friend_id', $target->id)->delete();
            }
            if (Schema::hasTable('messages')) {
                DB::table('messages')->where('user_id', $target->id)->orWhere('friend_id', $target->id)->delete();
            }
            if (Schema::hasTable('favorites')) {
                DB::table('favorites')->where('user_id', $target->id)->delete();
            }
            if (Schema::hasTable('comments')) {
                $target->comments()->delete();
            }
            if (Schema::hasTable('ratings')) {
                $target->rating()->delete();
            }
            if (Schema::hasTable('drafts')) {
                DB::table('drafts')->where('user_id', $target->id)->delete();
            }
            if (Schema::hasTable('notifications')) {
                DB::table('notifications')->where('notifiable_id', $target->id)
                    ->where('notifiable_type', $target->getMorphClass())->delete();
            }
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $target->id)->delete();
            }
            $target->syncRoles([]);
            $target->delete();
        });
        $this->sessions->destroyUserSessions($target->id);
        $this->logs->log('user.deleted', $target, Auth::user(), ['username' => $target->username]);

        return redirect()->route('admin.users')->with('admin_status', 'Пользователь удалён.');
    }

    public function verifyEmail(string $username): RedirectResponse
    {
        $target = User::query()->where('username', $username)->firstOrFail();
        if ($target->email_verified_at === null) {
            $target->forceFill(['email_verified_at' => now()])->save();
            $this->logs->log('user.email_verified', $target, Auth::user());
        }

        return back()->with('admin_status', 'Почта подтверждена.');
    }

    public function resendVerification(string $username): RedirectResponse
    {
        $target = User::query()->where('username', $username)->firstOrFail();
        if ($target->email_verified_at !== null) {
            return back()->with('admin_status', 'Почта уже подтверждена.');
        }

        $target->sendEmailVerificationNotification();
        $this->logs->log('user.verification_resent', $target, Auth::user());

        return back()->with('admin_status', 'Письмо подтверждения отправлено.');
    }

    public function resetPassword(string $username): RedirectResponse
    {
        $target = User::query()->where('username', $username)->firstOrFail();
        $status = Password::broker()->sendResetLink(['email' => $target->email]);
        $this->logs->log('user.password_reset_link', $target, Auth::user());

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('admin_status', 'Ссылка на сброс пароля отправлена.');
        }

        return back()->withErrors(['password' => 'Не удалось отправить ссылку на сброс пароля.']);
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
