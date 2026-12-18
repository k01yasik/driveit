@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @php
        $profileUsername = $user['username'];
        $isOwner = $currentUserProfile;
    @endphp
    <div class="rd-container">
        <div class="rd-friends-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('user.profile', ['username' => $profileUsername]) }}">Профиль</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Друзья</span>
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>Друзья</h1>
                    <p class="rd-section-head__sub">
                        {{ $isOwner ? 'Люди, с которыми вы дружите на DriveIt.' : 'Люди, с которыми дружит '.$user['username'].'.' }}
                    </p>
                </div>
                @if ($isOwner)
                    <div class="rd-section-head__sort">
                        <a class="rd-btn rd-btn--outline rd-btn--sm" href="{{ route('user.requests', ['username' => $profileUsername]) }}">
                            <x-rd.icon name="clock" /> Заявки в друзья
                            @if (($friendRequestCount ?? 0) > 0)
                                <span class="rd-friends-tabs__count">{{ $friendRequestCount }}</span>
                            @endif
                        </a>
                    </div>
                @endif
            </div>

            <nav class="rd-friends-tabs" aria-label="Списки">
                <span class="rd-friends-tabs__item is-active" aria-current="page">
                    Все друзья
                    <span class="rd-friends-tabs__count" data-friend-count="friends">{{ $friendList->total() }}</span>
                </span>
            </nav>

            <section class="rd-friends-list" data-friend-list aria-label="Друзья">
                <div class="rd-friends-rows" data-friend-rows>
                    @forelse ($friendList as $friend)
                        @php($person = $friend->user)
                        <x-rd.friend-card :user="$person">
                            @if ($isOwner)
                                <a class="rd-btn rd-btn--outline rd-btn--sm" href="{{ route('user.friend.messages', ['username' => $profileUsername, 'friend' => $person->username]) }}">
                                    <x-rd.icon name="chat" /> Написать сообщение
                                </a>
                                <form method="POST" action="{{ route('user.friends.destroy', ['username' => $profileUsername, 'id' => $friend->user_id]) }}" data-friend-action-form data-count-key="friends">
                                    @csrf
                                    @method('DELETE')
                                    <button class="rd-btn rd-btn--outline rd-btn--sm" type="submit">Удалить из друзей</button>
                                </form>
                            @endif
                        </x-rd.friend-card>
                    @empty
                        @include('user.partials.friends-empty', ['kind' => 'friends'])
                    @endforelse
                </div>
                <template data-friend-empty>
                    @include('user.partials.friends-empty', ['kind' => 'friends'])
                </template>
                <div data-friend-pagination>
                    <x-rd.pagination :paginator="$friendList" :paginator-urls="true" />
                </div>
            </section>
        </div>
    </div>
@endsection
