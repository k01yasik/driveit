@extends('layouts.admin')

@section('admin-title', 'Пользователи')

@section('admin-actions')
    <a class="admin-btn admin-btn--primary" href="{{ route('admin.users.create') }}">
        <x-admin.icon name="user-plus" :size="20"/>Добавить пользователя
    </a>
@endsection

@section('content')
    @php
        $tabs = [
            ['label' => 'Все', 'count' => $counts['all'], 'href' => route('admin.users'), 'active' => request()->routeIs('admin.users')],
            ['label' => 'Активные', 'count' => $counts['verified'], 'href' => route('admin.verified'), 'active' => request()->routeIs('admin.verified')],
            ['label' => 'Не подтвердили почту', 'count' => $counts['unverified'], 'href' => route('admin.unverified'), 'active' => request()->routeIs('admin.unverified')],
            ['label' => 'Заблокированные', 'count' => $counts['banned'], 'href' => route('admin.banned'), 'active' => request()->routeIs('admin.banned')],
        ];

        $formatRuDate = static function ($value): string {
            if (!$value) {
                return '—';
            }
            try {
                return str_replace('.', '', \Illuminate\Support\Carbon::parse($value)->locale('ru')->translatedFormat('j M Y'));
            } catch (\Throwable) {
                return '—';
            }
        };

        $formatDateTime = static function ($value): string {
            if (!$value) {
                return '—';
            }
            try {
                return \Illuminate\Support\Carbon::parse($value)->format('d.m.Y H:i');
            } catch (\Throwable) {
                return '—';
            }
        };

        $formatActivity = static function ($value): array {
            if (!$value) {
                return ['label' => '—', 'online' => false];
            }
            try {
                $at = \Illuminate\Support\Carbon::parse($value);
            } catch (\Throwable) {
                return ['label' => '—', 'online' => false];
            }
            $now = \Illuminate\Support\Carbon::now();
            if ($at->greaterThanOrEqualTo($now->copy()->subMinutes(2))) {
                return ['label' => 'В сети', 'online' => true];
            }
            if ($at->isSameDay($now)) {
                $minutes = (int) $at->diffInMinutes($now);
                if ($minutes < 60) {
                    return ['label' => max(1, $minutes) . ' мин назад', 'online' => false];
                }

                return ['label' => max(1, (int) $at->diffInHours($now)) . ' ч назад', 'online' => false];
            }
            if ($at->isYesterday()) {
                return ['label' => 'Вчера, ' . $at->format('H:i'), 'online' => false];
            }

            return [
                'label' => str_replace('.', '', $at->copy()->locale('ru')->translatedFormat('j M Y')),
                'online' => false,
            ];
        };

        $userCount = $users instanceof \Illuminate\Support\Collection ? $users->count() : count($users);
    @endphp

    <section class="admin-card admin-moderation-card">
        <x-admin.tabs :tabs="$tabs" label="Разделы пользователей"/>

        <form class="admin-filters" method="GET" action="{{ route($listRoute) }}" role="search" aria-label="Фильтры пользователей">
            <input type="hidden" name="sort" value="{{ $sort }}">
            <label class="admin-search">
                <x-admin.icon name="search" :size="20"/>
                <input type="search" name="q" value="{{ $q }}" placeholder="Поиск по имени или почте" aria-label="Поиск по имени или почте">
            </label>
            <label class="admin-select">
                <select name="role" aria-label="Роль" onchange="this.form.submit()">
                    <option value="">Все роли</option>
                    @foreach ($roleOptions as $roleKey => $roleLabel)
                        <option value="{{ $roleKey }}" @selected($role === $roleKey)>{{ $roleLabel }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <label class="admin-select admin-select--lead">
                <span class="admin-select__lead"><x-admin.icon name="calendar" :size="18"/></span>
                <select name="period" aria-label="Дата регистрации" onchange="this.form.submit()">
                    @foreach ($periodOptions as $periodKey => $periodLabel)
                        <option value="{{ $periodKey }}" @selected($period === $periodKey)>{{ $periodKey === '' ? 'Дата регистрации' : $periodLabel }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <button type="submit" class="admin-btn admin-btn--secondary">
                <x-admin.icon name="sliders" :size="20"/>Фильтры
            </button>
            @if ($hasFilters)
                <a class="admin-btn admin-btn--secondary" href="{{ $resetUrl }}">Сбросить</a>
            @endif
        </form>

        <form id="admin-users-bulk-form" class="admin-bulk" method="POST" action="{{ route('admin.users.bulk') }}" data-admin-bulk hidden>
            @csrf
            <span>Выбрано: <span data-admin-count>0</span></span>
            <select name="action" aria-label="Массовое действие" required>
                <option value="ban">Заблокировать</option>
                <option value="unban">Разблокировать</option>
            </select>
            <button type="submit" class="admin-btn admin-btn--secondary admin-btn--sm">Применить</button>
        </form>

        <div class="admin-table-wrap">
            <table class="admin-table admin-table--detailed admin-moderation-table admin-users-table">
                <thead>
                    <tr>
                        <th scope="col" class="admin-table__check">
                            <input type="checkbox" class="admin-check" data-admin-check-all aria-label="Выбрать всех пользователей">
                        </th>
                        <th scope="col">Пользователь</th>
                        <th scope="col">Роль</th>
                        <th scope="col" class="admin-table__num">
                            <a class="admin-table__sort" href="{{ $sortUrls['posts'] }}">Посты <x-admin.icon name="arrow-down" :size="16"/></a>
                        </th>
                        <th scope="col" class="admin-table__num" aria-label="Комментарии">
                            <x-admin.icon name="message-square" :size="18"/>
                        </th>
                        <th scope="col">
                            <a class="admin-table__sort" href="{{ $sortUrls['registered'] }}">Регистрация <x-admin.icon name="arrow-down" :size="16"/></a>
                        </th>
                        <th scope="col">
                            <a class="admin-table__sort" href="{{ $sortUrls['activity'] }}">Активность <x-admin.icon name="arrow-down" :size="16"/></a>
                        </th>
                        <th scope="col">Статус</th>
                        <th scope="col" class="admin-table__actions"><span class="admin-visually-hidden">Действия</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $userRow)
                        @php
                            $isModel = $userRow instanceof \App\User;
                            $username = (string) data_get($userRow, 'username');
                            $email = (string) data_get($userRow, 'email');
                            $firstName = data_get($userRow, 'profile.first_name');
                            $lastName = data_get($userRow, 'profile.last_name');
                            $displayName = trim((string) $firstName . ' ' . (string) $lastName);
                            if ($displayName === '') {
                                $displayName = $username !== '' ? $username : 'Без имени';
                            }
                            $avatar = data_get($userRow, 'profile.avatar');
                            $avatar = is_string($avatar) && $avatar !== '' && !str_contains($avatar, 'user.svg') ? $avatar : null;

                            $roleNames = $isModel
                                ? $userRow->roles->pluck('name')->all()
                                : collect($userRow['roles'] ?? [])->pluck('name')->all();
                            if (in_array('admin', $roleNames, true)) {
                                $roleLabel = 'Администратор';
                                $roleIcon = 'crown';
                                $roleAccent = true;
                            } elseif (in_array('moderator', $roleNames, true)) {
                                $roleLabel = 'Модератор';
                                $roleIcon = 'shield-check';
                                $roleAccent = true;
                            } else {
                                $roleLabel = 'Участник';
                                $roleIcon = 'user';
                                $roleAccent = false;
                            }

                            $isBanned = $isModel ? $userRow->rip !== null : !empty($userRow['rip'] ?? null);
                            $isVerified = data_get($userRow, 'email_verified_at') !== null;
                            if ($isBanned) {
                                $statusLabel = 'Заблокирован';
                                $statusTone = 'danger';
                            } elseif (!$isVerified) {
                                $statusLabel = 'Не подтверждён';
                                $statusTone = 'warning';
                            } else {
                                $statusLabel = 'Активен';
                                $statusTone = 'success';
                            }

                            $postsCount = (int) (data_get($userRow, 'posts_count') ?? 0);
                            $commentsCount = (int) (data_get($userRow, 'comments_count') ?? 0);
                            $registered = $formatRuDate(data_get($userRow, 'created_at'));
                            $activityInfo = $formatActivity(data_get($userRow, 'last_seen_at') ?? data_get($userRow, 'updated_at'));
                        @endphp
                        <tr>
                            <td class="admin-table__check">
                                <input type="checkbox" class="admin-check" data-admin-row-check
                                       form="admin-users-bulk-form" name="ids[]" value="{{ data_get($userRow, 'id') }}"
                                       aria-label="Выбрать пользователя {{ $displayName }}">
                            </td>
                            <td>
                                <div class="admin-cell-main">
                                    <x-admin.avatar :src="$avatar" :name="$displayName" size="lg"/>
                                    <div class="admin-cell-text">
                                        <span class="admin-cell-title">{{ $displayName }}</span>
                                        <span class="admin-cell-meta">{{ $email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="admin-role">
                                    <span @class(['admin-role__icon', 'admin-role__icon--accent' => $roleAccent])>
                                        <x-admin.icon :name="$roleIcon" :size="18"/>
                                    </span>
                                    {{ $roleLabel }}
                                </span>
                            </td>
                            <td class="admin-table__num">{{ $postsCount }}</td>
                            <td class="admin-table__num">{{ $commentsCount }}</td>
                            <td class="admin-table__num">{{ $registered }}</td>
                            <td class="admin-activity">
                                @if ($activityInfo['online'])
                                    <span class="admin-activity__online">
                                        <span class="admin-activity__dot" aria-hidden="true"></span>В сети
                                    </span>
                                @else
                                    {{ $activityInfo['label'] }}
                                @endif
                            </td>
                            <td>
                                <x-admin.badge :tone="$statusTone">{{ $statusLabel }}</x-admin.badge>
                            </td>
                            <td class="admin-table__actions">
                                <div class="admin-table__actions-inner">
                                    <a class="admin-icon-btn"
                                       href="{{ route('admin.user.edit', ['username' => $username]) }}"
                                       aria-label="Редактировать пользователя">
                                        <x-admin.icon name="pencil" :size="20"/>
                                    </a>
                                    <details class="admin-menu">
                                        <summary aria-label="Действия с пользователем"><x-admin.icon name="more-horizontal" :size="20"/></summary>
                                        <div class="admin-menu__panel">
                                            <a class="admin-menu__item" href="{{ route('admin.user.show', ['username' => $username]) }}">Открыть карточку</a>
                                            <a class="admin-menu__item" href="{{ route('user.profile', ['username' => $username]) }}">Профиль на сайте</a>
                                        </div>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="admin-empty-cell">Пользователи не найдены</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
            <x-admin.pagination
                :from="$users->firstItem() ?? 0"
                :to="$users->lastItem() ?? 0"
                :total="$users->total()"
                :current="$users->currentPage()"
                :last="$users->lastPage()"
                :url-pattern="$pageUrlPattern"
                :urls="[1 => $firstPageUrl ?? route($listRoute)]"
            />
        @endif
    </section>
@endsection