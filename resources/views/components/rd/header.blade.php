@props(['sections' => collect(), 'active' => 'home'])
@php
    $user = auth()->user();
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
            <svg class="rd-logo__peaks" viewBox="0 0 130 30" aria-hidden="true"><path d="m1 28 24-12L44 1l17 12 13-9 13 10 12-9 14 12 16 6M25 16l11 1 8-7 9 10 8-7M69 10l5 8 6-7" /></svg>
            <span class="rd-logo__text">Drive<span>It</span></span>
        </a>

        <nav class="rd-nav" aria-label="Основная навигация">
            <a class="rd-nav__item {{ $active === 'home' ? 'is-active' : '' }}" href="{{ route('page.home') }}">
                <x-rd.icon name="home" />Главная
            </a>
            {{-- по макету в шапке: Главная, Бортжурналы, Маршруты, Посты --}}
            @foreach (collect($sections)->filter(fn ($section) => in_array($section->name, ['journal', 'routes'], true))->unique('name') as $section)
                <a class="rd-nav__item {{ $active === $section->name ? 'is-active' : '' }}"
                   href="{{ route('category.show', ['category' => $section->name]) }}">
                    <x-rd.section-icon :slug="$section->name" />{{ $section->displayName }}
                </a>
            @endforeach
            <a class="rd-nav__item {{ $active === 'posts' ? 'is-active' : '' }}" href="{{ route('posts.index') }}">
                <x-rd.icon name="doc" />Посты
            </a>
        </nav>

        <div class="rd-header__side">
            <form class="rd-search" role="search" method="GET" action="{{ route('search.index') }}">
                <label class="rd-sr" for="rd-search-input">Поиск по сайту</label>
                <x-rd.icon name="search" />
                <input id="rd-search-input" name="search" type="text" placeholder="Поиск по сайту…" autocomplete="off">
                <button type="submit" aria-label="Найти"><x-rd.icon name="arrow-right" /></button>
            </form>

            {{-- мобильная иконка поиска: на узком экране поле поиска скрыто --}}
            <a class="rd-search-link" href="{{ route('search.index') }}" aria-label="Поиск по сайту">
                <x-rd.icon name="search" />
            </a>

            @auth
                <a class="rd-iconbtn" href="{{ route('user.messages', ['username' => $user->username]) }}" aria-label="Сообщения и уведомления">
                    <x-rd.icon name="bell" />
                </a>
                <details class="rd-account">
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
                    <x-rd.icon name="chevron-down" />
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

            {{-- бургер по макету: текстовое меню и вход уезжают в выпадающее меню --}}
            <details class="rd-burger">
                <summary class="rd-burger__toggle" aria-label="Меню">
                    <x-rd.icon name="menu" />
                </summary>
                <div class="rd-burger__panel">
                    <a class="{{ $active === 'home' ? 'is-active' : '' }}" href="{{ route('page.home') }}">
                        <x-rd.icon name="home" />Главная
                    </a>
                    @foreach (collect($sections)->filter(fn ($section) => in_array($section->name, ['journal', 'routes'], true))->unique('name') as $section)
                        <a class="{{ $active === $section->name ? 'is-active' : '' }}"
                           href="{{ route('category.show', ['category' => $section->name]) }}">
                            <x-rd.section-icon :slug="$section->name" />{{ $section->displayName }}
                        </a>
                    @endforeach
                    <a class="{{ $active === 'posts' ? 'is-active' : '' }}" href="{{ route('posts.index') }}">
                        <x-rd.icon name="doc" />Посты
                    </a>
                    @auth
                        <a href="{{ route('user.profile', ['username' => $user->username]) }}">
                            <x-rd.icon name="users" />Мой профиль
                        </a>
                    @else
                        <a href="{{ route('login') }}"><x-rd.icon name="users" />Войти</a>
                        <a href="{{ route('register') }}"><x-rd.icon name="plus" />Регистрация</a>
                    @endauth
                </div>
            </details>
        </div>
    </div>
</header>
