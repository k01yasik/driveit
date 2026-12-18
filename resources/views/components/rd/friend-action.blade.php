@props(['profile', 'username', 'template' => true, 'redirect' => 'profile'])
@php
    $relationship = $profile['relationship'] ?? 'none';
    $viewer = auth()->user();
    $profileId = $profile['user']['id'];
@endphp
@if ($relationship === 'none')
    <button type="button" class="rd-btn rd-btn--primary rd-friend-action" data-friend-action="add"
            data-friend="{{ $profileId }}" data-friend-url="{{ route('users.store') }}">
        <x-rd.icon name="plus" /> Добавить в друзья
    </button>
    @if ($template)
        <template id="friend-outgoing-template">
            <a class="rd-btn rd-btn--outline rd-friend-action" href="{{ route('user.requests', ['username' => $viewer->username]) }}">
                <x-rd.icon name="clock" /> Заявка отправлена
            </a>
        </template>
    @endif
@elseif ($relationship === 'outgoing')
    <a class="rd-btn rd-btn--outline rd-friend-action" href="{{ route('user.requests', ['username' => $viewer->username]) }}">
        <x-rd.icon name="clock" /> Заявка отправлена
    </a>
@elseif ($relationship === 'incoming')
    <form method="POST" action="{{ route('user.requests.confirmation') }}">
        @csrf
        <input type="hidden" name="id" value="{{ $profileId }}">
        @if ($redirect === 'profile')
            <input type="hidden" name="redirect_to" value="profile">
            <input type="hidden" name="profile_username" value="{{ $username }}">
        @endif
        <button class="rd-btn rd-btn--primary" type="submit"><x-rd.icon name="check" /> Принять заявку</button>
    </form>
    <a class="rd-btn rd-btn--outline" href="{{ route('user.requests', ['username' => $viewer->username]) }}">Все заявки</a>
@elseif ($relationship === 'friends')
    <span class="rd-btn rd-btn--outline rd-friend-action is-static"><x-rd.icon name="check" /> В друзьях</span>
    <a class="rd-btn rd-btn--solid" href="{{ route('user.friend.messages', ['username' => $viewer->username, 'friend' => $username]) }}">
        <x-rd.icon name="chat" /> Написать сообщение
    </a>
@endif
