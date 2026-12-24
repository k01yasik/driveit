<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('admin-title', 'Панель управления') · DriveIt</title>
    <link rel="icon" href="{{ asset('favicon-32x32.png') }}">
    @vite(['resources/assets/sass/app.scss', 'resources/assets/js/app.ts'])
    @stack('admin-styles')
</head>
<body class="admin-page">
    @php
        $administrator = auth()->user();
        $adminAvatar = $administrator?->profile?->avatar ?: null;
        $adminName = $administrator?->username ?? 'Admin';
        $adminNav = \App\Support\AdminNav::items();
        $adminUnread = $administrator
            ? app(\App\Services\NotificationService::class)->unreadCount($administrator)
            : 0;
    @endphp

    <a class="admin-skip-link" href="#admin-content">К содержимому</a>

    <header class="admin-header">
        <div class="admin-header__left">
            <button type="button" class="admin-menu-toggle" aria-controls="admin-sidebar" aria-expanded="false" aria-label="Открыть меню разделов">
                <x-admin.icon name="menu" :size="22"/>
            </button>
            <a class="admin-header__brand" href="{{ route('admin.index') }}" aria-label="DriveIt — панель управления">
                <img src="{{ asset('images/admin/logo.png') }}" width="150" height="66" alt="DriveIt">
            </a>
            <span class="admin-header__divider" aria-hidden="true"></span>
            <span class="admin-header__caption">Панель управления</span>
        </div>
        <div class="admin-header__right">
            <form class="admin-header__search" action="{{ route('search.index') }}" method="get" role="search">
                <x-admin.icon name="search" :size="20"/>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Поиск по публикациям" aria-label="Поиск по публикациям">
            </form>
            <a aria-label="Открыть сайт" class="admin-header__site" href="{{ route('page.home') }}">
                <x-admin.icon name="external" :size="20"/>
                <span>Открыть сайт</span>
            </a>
            <a class="admin-header__bell" href="{{ route('user.notifications', ['username' => $adminName]) }}" aria-label="Уведомления{{ $adminUnread > 0 ? ' (непрочитанных: ' . $adminUnread . ')' : '' }}">
                <x-admin.icon name="bell" :size="24"/>
                @if ($adminUnread > 0)
                    <span class="admin-header__bell-dot" aria-hidden="true"></span>
                @endif
            </a>
            <a class="admin-header__profile" href="{{ route('user.profile', ['username' => $adminName]) }}" aria-label="Профиль администратора">
                <x-admin.avatar :src="$adminAvatar" :name="$adminName"/>
                <x-admin.icon name="chevron-down" :size="16"/>
            </a>
        </div>
    </header>

    <div class="admin-shell">
        <div class="admin-nav-backdrop" aria-hidden="true"></div>
        <aside class="admin-sidebar" id="admin-sidebar">
            <nav class="admin-sidebar__nav" aria-label="Разделы админ-панели">
                <div class="admin-nav-heading">Панель управления</div>
                <div class="admin-nav">
                    @php $navGroup = null; @endphp
                    @foreach ($adminNav as $item)
                        @if (!empty($item['group']) && $item['group'] !== $navGroup)
                            @php $navGroup = $item['group']; @endphp
                            <div class="admin-nav-group">{{ $navGroup }}</div>
                        @endif
                        @if (!empty($item['divider_before']))
                            <span class="admin-nav__divider" role="separator"></span>
                        @endif
                        @php $isActive = request()->routeIs(...$item['active']); @endphp
                        <a href="{{ route($item['route']) }}"
                           @class(['admin-nav__link', 'is-active' => $isActive])
                           @if ($isActive) aria-current="page" @endif>
                            <span class="admin-nav__icon"><x-admin.icon :name="$item['icon']" :size="24" :stroke="1.9"/></span>
                            <span class="admin-nav__label">{{ $item['label'] }}</span>
                            @if (isset($item['count']))
                                <span @class(['admin-nav__count', 'admin-nav__count--alert' => !empty($item['alert'])])>{{ $item['count'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
                <div class="admin-sidebar__art" aria-hidden="true">
                    <img src="{{ asset('images/admin/sidebar-art.png') }}" width="284" height="320" alt="">
                </div>
            </nav>
        </aside>

        <main class="admin-main" id="admin-content" tabindex="-1">
            <div class="admin-main__inner">
                <div class="admin-page-head">
                    <h1 class="admin-page-title">@yield('admin-title', 'Панель управления')</h1>
                    @hasSection('admin-actions')
                        <div class="admin-page-actions">@yield('admin-actions')</div>
                    @endif
                </div>
                @hasSection('admin-toolbar')
                    <div class="admin-page-toolbar">@yield('admin-toolbar')</div>
                @endif
                @if ($errors->any())
                    <div class="admin-flash admin-flash--error" role="alert">
                        <ul class="admin-flash__list">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
                @if (session('admin_status'))
                    <div class="admin-bulk admin-flash" role="status">{{ session('admin_status') }}</div>
                @endif
            </div>
        </main>
    </div>

    @stack('admin-scripts')
</body>
</html>
