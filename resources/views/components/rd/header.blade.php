@props(['active' => null])
@inject('messageService', 'App\Services\MessageService')
@php
    $user = auth()->user();
    $active ??= match (true) {
        request()->routeIs('page.home', 'page.paginate') => 'home',
        request()->routeIs('category.*') => request()->route('category'),
        request()->routeIs('posts.*', 'best.*') => 'posts',
        default => '',
    };
    $unreadMessages = $user ? $messageService->getUnreadCount($user->id) : 0;
    $initials = function (string $name): string {
        $parts = preg_split('/[\s._-]+/u', trim($name)) ?: [];
        $letters = '';
        foreach ($parts as $part) {
            if ($part !== '') {
                $letters .= mb_strtoupper(mb_substr($part, 0, 1));
            }
            if (mb_strlen($letters) === 2) {
                break;
            }
        }
        return $letters !== '' ? $letters : mb_strtoupper(mb_substr($name, 0, 2));
    };
@endphp
<header class="rd-header">
    <div class="rd-container rd-header__inner">
        <a class="rd-logo rd-logo--mountains" href="{{ route('page.home') }}" aria-label="DriveIt — главная">
            <img class="rd-logo__peaks rd-logo__peaks--desktop" src="{{ asset('images/rd/navigation/mountains.svg') }}" alt="">
            <img class="rd-logo__peaks rd-logo__peaks--mobile" src="{{ asset('images/rd/navigation/mountains-mobile.svg') }}" alt="">
            <span class="rd-logo__text">Drive<span>It</span></span>
        </a>

        <nav class="rd-nav" aria-label="Основная навигация">
            <x-rd.navigation-links :active="$active" />
        </nav>

        <div class="rd-header__side">
            <form class="rd-search" role="search" method="GET" action="{{ route('search.index') }}">
                <label class="rd-sr" for="rd-search-input">Поиск по сайту</label>
                <button type="submit" aria-label="Найти"><x-rd.navigation-icon name="search" /></button>
                <input id="rd-search-input" name="search" type="search" placeholder="Поиск по сайту…" value="{{ request('search') }}" required>
            </form>

            <details class="rd-search-mobile" data-rd-disclosure>
                <summary class="rd-search-link" aria-label="Открыть поиск по сайту">
                    <x-rd.navigation-icon name="search" />
                </summary>
                <form class="rd-search-panel" role="search" method="GET" action="{{ route('search.index') }}">
                    <label class="rd-sr" for="rd-mobile-search-input">Поиск по сайту</label>
                    <input id="rd-mobile-search-input" name="search" type="search" placeholder="Поиск по сайту…" value="{{ request('search') }}" required>
                    <button type="submit">Найти</button>
                </form>
            </details>

            @auth
                <a class="rd-iconbtn rd-notifications" href="{{ route('user.messages', ['username' => $user->username]) }}" aria-label="Сообщения">
                    <span class="rd-notifications__desktop"><x-rd.navigation-icon name="bell" /></span>
                    <span class="rd-notifications__mobile"><x-rd.navigation-icon name="bell-mobile" /></span>
                    @if ($unreadMessages > 0)
                        <span class="rd-notifications__dot" aria-hidden="true"></span>
                        <span class="rd-sr">Непрочитанных сообщений: {{ $unreadMessages }}</span>
                    @endif
                </a>
                <details class="rd-account" data-rd-disclosure>
                    <summary class="rd-user" aria-label="Меню пользователя">
                        <span class="rd-ava rd-ava--dark">
                            @php
                                $displayName = trim(($user->profile?->first_name ?? '') . ' ' . ($user->profile?->last_name ?? ''));
                                $displayName = $displayName !== '' ? $displayName : $user->username;
                            @endphp
                            @if (!empty($user->profile?->avatar) && !str_contains((string) $user->profile->avatar, 'user.svg'))
                                <img src="{{ $user->profile->avatar }}" alt="{{ $displayName }}">
                            @else
                                {{ $initials($displayName) }}
                            @endif
                        </span>
                        <span class="rd-user__chevron"><x-rd.navigation-icon name="chevron" /></span>
                    </summary>
                    <div class="rd-dropdown">
                        <a href="{{ route('user.profile', ['username' => $user->username]) }}">Мой профиль</a>
                        <a href="{{ route('user.posts.index', ['username' => $user->username]) }}">Мои посты</a>
                        <a href="{{ route('user.settings', ['username' => $user->username]) }}">Настройки</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit">Выйти</button>
                        </form>
                    </div>
                </details>
            @else
                <span class="rd-guest">
                    <a class="rd-btn rd-btn--primary rd-btn--sm" href="{{ route('login') }}">Войти</a>
                    <a class="rd-btn rd-btn--ghost rd-btn--sm" href="{{ route('register') }}">Регистрация</a>
                </span>
            @endauth

            <details class="rd-burger" data-rd-disclosure>
                <summary class="rd-burger__toggle" aria-label="Меню">
                    <x-rd.navigation-icon name="menu" />
                </summary>
                <nav class="rd-burger__panel" aria-label="Мобильная навигация">
                    <x-rd.navigation-links :active="$active" />
                    @guest
                        <a href="{{ route('login') }}"><x-rd.icon name="users" />Войти</a>
                        <a href="{{ route('register') }}"><x-rd.icon name="plus" />Регистрация</a>
                    @endguest
                </nav>
            </details>
        </div>
    </div>
</header>
