@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @php
        $username = $user['username'];
        $tabs = [
            'incoming' => ['label' => 'Входящие', 'count' => $friendRequests->total()],
            'outgoing' => ['label' => 'Исходящие', 'count' => $outgoingRequests->total()],
        ];
        $activeRequests = $tab === 'outgoing' ? $outgoingRequests : $friendRequests;
    @endphp
    <div class="rd-container">
        <div class="rd-friends-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('user.profile', ['username' => $username]) }}">Профиль</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('user.friends', ['username' => $username]) }}">Друзья</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Заявки в друзья</span>
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>Заявки в друзья</h1>
                    <p class="rd-section-head__sub">Принимайте входящие заявки и следите за отправленными.</p>
                </div>
                <div class="rd-section-head__sort">
                    <a class="rd-btn rd-btn--outline rd-btn--sm" href="{{ route('user.friends', ['username' => $username]) }}">
                        <x-rd.icon name="users" /> Мои друзья
                    </a>
                </div>
            </div>

            <nav class="rd-friends-tabs" aria-label="Тип заявок">
                @foreach ($tabs as $key => $item)
                    <a class="rd-friends-tabs__item @if ($tab === $key) is-active @endif"
                       href="{{ route('user.requests', ['username' => $username, 'tab' => $key]) }}"
                       @if ($tab === $key) aria-current="page" @endif>
                        {{ $item['label'] }}
                        <span class="rd-friends-tabs__count" data-friend-count="{{ $key }}">{{ $item['count'] }}</span>
                    </a>
                @endforeach
            </nav>

            <section class="rd-friends-list" data-friend-list aria-label="{{ $tab === 'outgoing' ? 'Исходящие заявки' : 'Входящие заявки' }}">
                <div class="rd-friends-rows" data-friend-rows>
                    @forelse ($activeRequests as $friendRequest)
                        @php($person = $tab === 'outgoing' ? $friendRequest->recipient : $friendRequest->user)
                        <x-rd.friend-card :user="$person" :meta="$friendRequest->created_at?->format('d.m.Y')">
                            @if ($tab === 'incoming')
                                <form method="POST" action="{{ route('user.requests.confirmation') }}" data-friend-action-form data-count-key="incoming">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $person->id }}">
                                    <button class="rd-btn rd-btn--primary rd-btn--sm" type="submit"><x-rd.icon name="check" /> Принять</button>
                                </form>
                                <form method="POST" action="{{ route('user.requests.destroy', ['username' => $username, 'id' => $person->id]) }}" data-friend-action-form data-count-key="incoming">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="outgoing" value="0">
                                    <button class="rd-btn rd-btn--outline rd-btn--sm" type="submit">Отклонить</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('user.requests.destroy', ['username' => $username, 'id' => $person->id]) }}" data-friend-action-form data-count-key="outgoing">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="outgoing" value="1">
                                    <button class="rd-btn rd-btn--outline rd-btn--sm" type="submit">Отменить заявку</button>
                                </form>
                            @endif
                        </x-rd.friend-card>
                    @empty
                        @include('user.partials.friends-empty', ['kind' => 'requests', 'tab' => $tab])
                    @endforelse
                </div>
                <template data-friend-empty>
                    @include('user.partials.friends-empty', ['kind' => 'requests', 'tab' => $tab])
                </template>
                <div data-friend-pagination>
                    <x-rd.pagination :paginator="$activeRequests" :paginator-urls="true" />
                </div>
            </section>
        </div>
    </div>
@endsection
