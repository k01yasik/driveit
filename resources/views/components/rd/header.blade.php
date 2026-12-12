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
        <a class="rd-logo" href="{{ route('page.home') }}">Drive<span>It</span></a>

        <nav class="rd-nav" aria-label="Основная навигация">
            <a class="rd-nav__item {{ $active === 'home' ? 'is-active' : '' }}" href="{{ route('page.home') }}">
                <x-rd.icon name="home" />Главная
            </a>
            {{-- по макету в шапке: Главная, Бортжурналы, Маршруты, Посты --}}
            @foreach (collect($sections)->filter(fn ($section) => in_array($section->name, ['journal', 'routes'], true)) as $section)
                <a class="rd-nav__item {{ $active === $section->name ? 'is-active' : '' }}"
                   href="{{ route('category.show', ['category' => $section->name]) }}">
                    <x-rd.section-icon :slug="$section->name" />{{ $section->displayName }}
                </a>
            @endforeach
            <a class="rd-nav__item {{ $active === 'posts' ? 'is-active' : '' }}" href="{{ route('posts.index') }}">
                <x-rd.icon name="chat" />Посты
            </a>
        </nav>

        <div class="rd-header__side">
            <form class="rd-search" role="search" method="GET" action="{{ route('search.index') }}">
                <label class="rd-sr" for="rd-search-input">Поиск по сайту</label>
                <x-rd.icon name="search" />
                <input id="rd-search-input" name="search" type="text" placeholder="Поиск по сайту…" autocomplete="off">
                <button type="submit" aria-label="Найти"><x-rd.icon name="arrow-right" /></button>
            </form>

            @auth
                <a class="rd-iconbtn" href="{{ route('user.messages', ['username' => $user->username]) }}" aria-label="Сообщения и уведомления">
                    <x-rd.icon name="bell" /><span class="rd-iconbtn__dot"></span>
                </a>
                <a class="rd-user" href="{{ route('user.profile', ['username' => $user->username]) }}">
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
                    {{ $user->username }}
                    <x-rd.icon name="chevron-down" />
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rd-btn rd-btn--ghost rd-btn--sm">Выйти</button>
                </form>
            @else
                <a class="rd-btn rd-btn--primary rd-btn--sm" href="{{ route('login') }}">Войти</a>
                <a class="rd-btn rd-btn--ghost rd-btn--sm" href="{{ route('register') }}">Регистрация</a>
            @endauth
        </div>
    </div>
</header>
