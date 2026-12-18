@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @inject('friendCards', 'App\Services\FriendCardPresenter')
    @php
        $username = $user['username'];
        $person = $friendCards->fromArray($friend);
    @endphp
    <div class="rd-container">
        <div class="rd-messages-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('user.profile', ['username' => $username]) }}">Профиль</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('user.messages', ['username' => $username]) }}">Сообщения</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ $person['name'] }}</span>
            </nav>

            <section class="rd-chat" aria-label="Переписка с {{ $person['name'] }}">
                <header class="rd-chat__head">
                    <a class="rd-chat__person" href="{{ route('user.profile', ['username' => $person['username']]) }}">
                        <x-rd.ava :name="$person['name']" :avatar="$person['avatar']" size="lg" />
                        <span class="rd-chat__who">
                            <span class="rd-chat__name">{{ $person['name'] }}</span>
                            <span class="rd-chat__login">{{ '@'.$person['username'] }}</span>
                        </span>
                    </a>
                    <a class="rd-btn rd-btn--outline rd-btn--sm" href="{{ route('user.profile', ['username' => $person['username']]) }}">
                        Профиль
                    </a>
                </header>

                <div class="rd-chat__messages" data-message-url="{{ route('message.store', ['username' => $username]) }}"
                     data-read-url="{{ route('message.read', [$username, $person['username']]) }}"
                     data-friend="{{ $friend['id'] }}">
                    @if ($hasMore && $oldestId)
                        <a class="rd-chat__older"
                           href="{{ route('user.friend.messages', ['username' => $username, 'friend' => $person['username'], 'before' => $oldestId]) }}">
                            Показать более ранние сообщения
                        </a>
                    @endif

                    @forelse ($messages as $message)
                        @php
                            $own = (int) $message['user_id'] === (int) $user['id'];
                            $author = $own ? null : $friendCards->fromArray($message['user']);
                        @endphp
                        <article class="rd-bubble {{ $own ? 'rd-bubble--own' : 'rd-bubble--friend' }}" data-message-id="{{ $message['id'] }}">
                            @unless ($own)
                                <span class="rd-bubble__avatar">
                                    <x-rd.ava :name="$author['name']" :avatar="$author['avatar']" />
                                </span>
                            @endunless
                            <div class="rd-bubble__body">
                                <div class="rd-bubble__text">{!! $message['text'] !!}</div>
                                <time class="rd-bubble__time" datetime="{{ $message['time_iso'] }}">{{ $message['time_label'] }}</time>
                            </div>
                        </article>
                    @empty
                        <p class="rd-chat__empty welcome-chat">
                            {{ $canSendMessages ? 'Начните диалог — напишите первое сообщение.' : 'Сообщений пока нет.' }}
                        </p>
                    @endforelse
                </div>

                @if ($canSendMessages)
                    <form class="rd-chat__form" data-message-form>
                        <label class="rd-sr" for="chat-message-input">Текст сообщения</label>
                        <textarea class="rd-chat__input" id="chat-message-input" name="message" rows="1" maxlength="5000"
                                  placeholder="Напишите сообщение..." data-message-input></textarea>
                        <button class="rd-btn rd-btn--primary" type="submit" data-message-send>Отправить</button>
                    </form>
                    <p class="rd-chat__hint">Ctrl+Enter — отправить</p>
                    <p class="rd-chat__error" data-message-error role="alert" hidden></p>
                @else
                    <div class="rd-chat__locked">
                        <p>Переписка доступна только друзьям. Добавьте собеседника в друзья, чтобы написать.</p>
                        <div class="rd-chat__locked-actions">
                            <x-rd.friend-action
                                :profile="['relationship' => $relationship, 'user' => ['id' => $person['id']]]"
                                :username="$person['username']" />
                        </div>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
