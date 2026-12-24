<?php

namespace App\Repositories;

use App\Repositories\Interfaces\UserRepositoryInterface;
use App\User;
use App\Profile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class UserRepository implements UserRepositoryInterface
{
    public function getCurrentUserWithProfile(int $id):array
    {
        return User::with('profile')->where('id', $id)->firstOrFail()->toArray();
    }

    /**
     * @return array
     */
    public function getAllUsers(): array
    {
        return User::with('profile', 'rip')->orderBy('id')->get()->toArray();
    }

    public function getVerifiedUsers(): array
    {
        return User::with('profile', 'rip')->whereNotNull('email_verified_at')->whereDoesntHave('rip')->get()->toArray();
    }

    public function getUnverifiedUsers(): array
    {
        return User::with('profile', 'rip')->whereNull('email_verified_at')->get()->toArray();
    }

    public function getBannedUsers(): array
    {
        return User::with('profile', 'rip')->whereHas('rip')->get()->toArray();
    }

    public function getUserByUsername(string $username): array
    {
        return  User::with('profile', 'rip', 'roles')->where('username', $username)->firstOrFail()->toArray();
    }

    public function getMessageUser(string $username): array
    {
        return User::with('profile')->where('username', $username)->firstOrFail()->toArray();
    }

    public function getAllPublicUsers(int $id): array
    {
        return Profile::with('user:id,username')
            ->where('public', true)
            ->where('user_id', '<>', $id)
            ->whereHas('user', fn ($users) => $users->whereDoesntHave('rip'))
            ->orderBy('user_id')
            ->get()
            ->toArray();
    }

    /** @return \Illuminate\Database\Eloquent\Collection пользователи с профилями по id (ключ — id) */
    public function getUsersWithProfiles(array $ids): \Illuminate\Database\Eloquent\Collection
    {
        return User::with('profile')->whereKey($ids)->get()->keyBy('id');
    }

    /**
     * Каталог «Поиск друзей» постранично: публичные профили без самого зрителя и забаненных,
     * поиск по логину, имени, фамилии и городу, вкладка — отношение к зрителю.
     */
    public function paginatePublicUsers(int $viewerId, string $tab, string $q, int $perPage, int $page): LengthAwarePaginator
    {
        return $this->publicUsersQuery($viewerId, $tab, $q)
            ->orderBy('profiles.user_id')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function countPublicUsers(int $viewerId, string $tab, string $q): int
    {
        return $this->publicUsersQuery($viewerId, $tab, $q)->count();
    }

    private function publicUsersQuery(int $viewerId, string $tab, string $q): Builder
    {
        $query = Profile::query()
            ->with('user:id,username')
            ->where('profiles.public', true)
            ->where('profiles.user_id', '<>', $viewerId)
            ->whereHas('user', fn (Builder $users) => $users->whereDoesntHave('rip'));

        $q = trim($q);
        if ($q !== '') {
            // «!» — свой escape-символ: одинаково работает в MySQL и sqlite, знаки % и _ ищутся буквально.
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
            $query->where(function (Builder $where) use ($pattern): void {
                $where->whereHas('user', fn (Builder $users) => $users->whereRaw("username LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhereRaw("first_name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("last_name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("city LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        if ($tab === 'friends') {
            $query->whereExists(fn ($sub) => $this->pairExists($sub->selectRaw('1')->from('friends'), $viewerId, true));
        } elseif ($tab === 'requests') {
            $query->whereExists(fn ($sub) => $this->pairExists($sub->selectRaw('1')->from('friends'), $viewerId, false));
        }

        return $query;
    }

    /**
     * Коррелированный EXISTS по friends для профиля в каталоге: confirmed = друзья
     * (любая из двух строк пары), иначе — неподтверждённая заявка отправителя (owner = true)
     * в любую сторону. Те же правила, что у FriendService::getDirectoryStatus.
     */
    private function pairExists($sub, int $viewerId, bool $confirmed)
    {
        $sub->where('friends.confirmed', $confirmed);
        if (!$confirmed) {
            $sub->where('friends.owner', true);
        }

        return $sub->where(function ($pair) use ($viewerId): void {
            $pair->where(function ($row) use ($viewerId): void {
                $row->whereColumn('friends.user_id', 'profiles.user_id')
                    ->where('friends.friend_id', $viewerId);
            })->orWhere(function ($row) use ($viewerId): void {
                $row->where('friends.user_id', $viewerId)
                    ->whereColumn('friends.friend_id', 'profiles.user_id');
            });
        });
    }

    public function getAllUnbannedUsers(): array
    {
        return User::with('profile')->whereDoesntHave('rip')->get()->toArray();
    }
}