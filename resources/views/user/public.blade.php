@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @php
        $viewerUsername = $user['username'];
        $tabs = [
            'all' => ['label' => 'Все', 'count' => $counts['all']],
            'friends' => ['label' => 'В друзьях', 'count' => $counts['friends']],
            'requests' => ['label' => 'Заявки', 'count' => $counts['requests']],
        ];
        $resetUrl = route('users', array_filter([
            'username' => $viewerUsername,
            'tab' => $tab === 'all' ? null : $tab,
        ]));
        $allUrl = route('users', ['username' => $viewerUsername, 'tab' => 'all']);
    @endphp
    <div class="rd-container">
        <div class="rd-friends-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('user.profile', ['username' => $viewerUsername]) }}">Профиль</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('user.friends', ['username' => $viewerUsername]) }}">Друзья</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Поиск друзей</span>
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>Поиск друзей</h1>
                    <p class="rd-section-head__sub">Найдите людей по имени, логину или городу.</p>
                </div>
                <div class="rd-section-head__sort">
                    <a class="rd-btn rd-btn--outline rd-btn--sm" href="{{ route('user.requests', ['username' => $viewerUsername]) }}">
                        <x-rd.icon name="clock" /> Заявки в друзья
                        @if (($friendRequestCount ?? 0) > 0)
                            <span class="rd-friends-tabs__count">{{ $friendRequestCount }}</span>
                        @endif
                    </a>
                </div>
            </div>

            <form class="rd-friends-search" method="GET" action="{{ route('users', ['username' => $viewerUsername]) }}" role="search">
                @if ($tab !== 'all')
                    <input type="hidden" name="tab" value="{{ $tab }}">
                @endif
                <label class="rd-sr" for="friend-search-q">Поиск по имени, логину или городу</label>
                <span class="rd-friends-search__icon" aria-hidden="true"><x-rd.icon name="search" /></span>
                <input class="rd-friends-search__input" id="friend-search-q" type="search" name="q" value="{{ $q }}"
                       maxlength="100" placeholder="Имя, логин или город" autocomplete="off">
                <button class="rd-btn rd-btn--primary rd-btn--sm" type="submit">Найти</button>
                @if ($q !== '')
                    <a class="rd-btn rd-btn--outline rd-btn--sm" href="{{ $resetUrl }}">Сбросить</a>
                @endif
            </form>

            <nav class="rd-friends-tabs" aria-label="Разделы каталога">
                @foreach ($tabs as $key => $item)
                    <a class="rd-friends-tabs__item @if ($tab === $key) is-active @endif"
                       href="{{ route('users', array_filter([
                           'username' => $viewerUsername,
                           'tab' => $key === 'all' ? null : $key,
                           'q' => $q !== '' ? $q : null,
                       ])) }}"
                       @if ($tab === $key) aria-current="page" @endif>
                        {{ $item['label'] }}
                        <span class="rd-friends-tabs__count" data-directory-count="{{ $key }}">{{ $item['count'] }}</span>
                    </a>
                @endforeach
            </nav>

            <section class="rd-friends-list" aria-label="Пользователи">
                @forelse ($people as $item)
                    @php($person = $item['person'])
                    <x-rd.friend-card :person="$person">
                        <x-rd.friend-action
                            :profile="['relationship' => $item['relation'], 'user' => ['id' => $person['id']]]"
                            :username="$person['username']"
                            :template="false"
                            redirect="requests" />
                    </x-rd.friend-card>
                @empty
                    <article class="rd-friends-empty" data-directory-empty-state>
                        <span class="rd-friends-empty__icon"><x-rd.icon name="{{ $q !== '' ? 'search' : 'users' }}" /></span>
                        @if ($q !== '')
                            <h2>Ничего не найдено</h2>
                            <p>Попробуйте изменить запрос или <a href="{{ $resetUrl }}">Сбросить поиск</a></p>
                        @elseif ($tab !== 'all')
                            <h2>В этом разделе пока никого нет</h2>
                            <p>Покажите всех пользователей каталога. <a href="{{ $allUrl }}">Показать всех</a></p>
                        @else
                            <h2>Пользователей пока нет</h2>
                            <p>Когда появятся другие участники с открытым профилем, они будут здесь.</p>
                        @endif
                    </article>
                @endforelse
            </section>

            {{-- общий шаблон для friend-action.ts: в каталоге он один на страницу, а не в каждой карточке --}}
            <template id="friend-outgoing-template">
                <a class="rd-btn rd-btn--outline rd-friend-action" href="{{ route('user.requests', ['username' => $viewerUsername]) }}">
                    <x-rd.icon name="clock" /> Заявка отправлена
                </a>
            </template>

            <x-rd.pagination :paginator="$paginator" :paginator-urls="true" />
        </div>
    </div>
@endsection
