@props(['active' => null])
@inject('notificationService', 'App\Services\NotificationService')
@inject('siteSettings', 'App\Services\SettingsService')
@php
    $user = auth()->user();
    $active ??= match (true) {
        request()->routeIs('page.home', 'page.paginate') => 'home',
        request()->routeIs('category.*') => request()->route('category'),
        request()->routeIs('posts.*', 'best.*') => 'posts',
        request()->routeIs('calculators.*') => 'calculators',
        default => '',
    };
    // Меню и точка колокольчика — по уведомлениям: непрочитанные личные сообщения
    // приходят в него отдельным уведомлением (см. MessageService::send).
    $userNotifications = $user
        ? $notificationService->headerData($user)
        : ['unread' => 0, 'latest' => collect()];
    $unreadNotifications = $userNotifications['unread'];
    $displayName = $user ? trim(($user->profile?->first_name ?? '') . ' ' . ($user->profile?->last_name ?? '')) : '';
    $displayName = $displayName !== '' ? $displayName : ($user?->username ?? '');
    $nameParts = preg_split('/[\s._-]+/u', trim($displayName), 2, PREG_SPLIT_NO_EMPTY) ?: [];
    $initials = mb_strtoupper(implode('', array_map(fn ($part) => mb_substr($part, 0, 1), $nameParts)) ?: mb_substr($displayName, 0, 2));
    $avatar = $user?->profile?->avatar;
    $avatar = $avatar && !str_contains($avatar, 'user.svg') ? $avatar : null;
    $search = request()->query('search');
    $search = is_string($search) ? $search : '';
@endphp
<header class="rd-header">
    <div class="rd-container rd-header__inner">
        <a class="rd-header__logo" href="{{ route('page.home') }}" aria-label="{{ $siteSettings->get('general.site_name') }} — главная">
            <img src="{{ asset($siteSettings->get('general.logo')) }}" width="131" height="47" alt="">
        </a>

        <nav class="rd-nav" aria-label="Основная навигация">
            <x-rd.navigation-links :active="$active" />
        </nav>

        <div class="rd-header__side">
            <x-rd.header-search :query="$search" />
            <details class="rd-search-mobile" data-rd-disclosure>
                <summary class="rd-header__toggle" aria-label="Поиск по сайту">
                    <x-rd.navigation-icon name="search" />
                    <x-rd.navigation-icon name="mobile-search-active" />
                </summary>
                <x-rd.header-search :query="$search" mobile />
            </details>

            @auth
                {{-- маркер для realtime: channel.ts берёт id из .channel и слушает user.{id} --}}
                <div class="channel hidden-element" data-id="{{ $user->id }}"></div>

                <details class="rd-notifications" data-rd-disclosure>
                    <summary class="rd-header__toggle" aria-label="Уведомления" @if ($unreadNotifications > 0) aria-describedby="rd-unread-notifications" @endif>
                        <span class="rd-toggle__idle">
                            <x-rd.navigation-icon name="bell" mobile="bell-mobile" />
                        </span>
                        <span class="rd-toggle__active">
                            <x-rd.navigation-icon name="desktop-bell-active" mobile="mobile-bell-active" />
                        </span>
                        @if ($unreadNotifications > 0)
                            <span class="rd-notifications__dot" aria-hidden="true"></span>
                            <span class="rd-sr" id="rd-unread-notifications">Непрочитанных уведомлений: {{ $unreadNotifications }}</span>
                        @endif
                    </summary>
                    <x-rd.navigation-icon name="notification-pointer" />
                    <x-rd.header-notifications
                        :notifications="$userNotifications['latest']"
                        :unread="$unreadNotifications"
                        :username="$user?->username"
                        :read-all-url="$user ? route('user.notifications.read-all', ['username' => $user->username]) : null"
                        :index-url="$user ? route('user.notifications', ['username' => $user->username]) : null" />
                </details>

                <details class="rd-account" data-rd-disclosure>
                    <summary class="rd-user" aria-label="Меню пользователя">
                        <x-rd.header-avatar :src="$avatar" :initials="$initials" />
                        <span class="rd-user__chevron"><x-rd.navigation-icon name="chevron" /></span>
                    </summary>
                    <div class="rd-header__panel rd-account__panel">
                        <div class="rd-account__name">
                            <x-rd.header-avatar :src="$avatar" :initials="$initials" />
                            <strong>{{ $displayName }}</strong>
                        </div>
                        <a class="rd-header__link" href="{{ route('user.profile', ['username' => $user->username]) }}"><x-rd.navigation-icon name="profile" />Мой профиль</a>
                        <a class="rd-header__link" href="{{ route('user.posts.index', ['username' => $user->username]) }}"><x-rd.navigation-icon name="publications" />Мои публикации</a>
                        <a class="rd-header__link" href="{{ route('user.settings', ['username' => $user->username]) }}"><x-rd.navigation-icon name="settings" />Настройки</a>
                        <form class="rd-account__logout" method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="rd-header__link" type="submit"><x-rd.navigation-icon name="logout" />Выйти</button>
                        </form>
                    </div>
                </details>
            @else
                <div class="rd-guest">
                    <a class="rd-header__login" href="{{ route('login') }}"><x-rd.navigation-icon name="login" />Войти</a>
                    <a class="rd-header__register" href="{{ route('register') }}">Зарегистрироваться</a>
                </div>
            @endauth

            <details class="rd-burger" data-rd-disclosure>
                <summary class="rd-header__toggle" aria-label="Меню">
                    <span class="rd-toggle__idle"><x-rd.navigation-icon name="menu" /></span>
                    <span class="rd-toggle__active rd-header__cross" aria-hidden="true"></span>
                </summary>
                <nav class="rd-header__panel rd-burger__panel" aria-label="Мобильная навигация">
                    <x-rd.navigation-links :active="$active" mobile />
                    @auth
                        <div class="rd-burger__account">
                            <a class="rd-header__link" href="{{ route('user.posts.index', ['username' => $user->username]) }}"><x-rd.navigation-icon name="publications" />Мои публикации</a>
                            <a class="rd-burger__action" href="{{ route('user.posts.create', ['username' => $user->username]) }}"><x-rd.navigation-icon name="create-post" />Создать пост</a>
                        </div>
                    @else
                        <div class="rd-burger__account">
                            <a class="rd-header__link" href="{{ route('login') }}"><x-rd.navigation-icon name="profile" />Войти</a>
                            <a class="rd-burger__action" href="{{ route('register') }}">Зарегистрироваться</a>
                        </div>
                    @endauth
                </nav>
            </details>
        </div>
    </div>
</header>
