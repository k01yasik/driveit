@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @inject('friendCards', 'App\Services\FriendCardPresenter')
    @php
        $username = $user['username'];
        $plainPreview = function (string $html): string {
            $text = preg_replace('#<(?:br|/p|/div|/li)\s*/?>#i', ' ', $html);
            $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = trim((string) preg_replace('/\s+/u', ' ', $text));

            return (string) preg_replace('/\s+([,.!?;:])/u', '$1', $text);
        };
        $dialogTime = function ($created) {
            if ($created->isToday()) {
                return $created->format('H:i');
            }

            return $created->isCurrentYear()
                ? $created->locale('ru')->isoFormat('D MMMM')
                : $created->format('d.m.Y');
        };
    @endphp
    <div class="rd-container">
        <div class="rd-messages-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('user.profile', ['username' => $username]) }}">Профиль</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Сообщения</span>
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>Сообщения</h1>
                    <p class="rd-section-head__sub">Личная переписка с друзьями.</p>
                </div>
                <div class="rd-section-head__sort">
                    <a class="rd-btn rd-btn--outline rd-btn--sm" href="{{ route('users', ['username' => $username]) }}">
                        <x-rd.icon name="users" /> Найти друзей
                    </a>
                </div>
            </div>

            <section class="rd-dialogs" aria-label="Диалоги">
                @forelse ($threads as $thread)
                    @php
                        $person = $friendCards->person($thread['user']);
                        $latest = $thread['latest'];
                        $preview = $latest ? $plainPreview($latest->text) : '';
                    @endphp
                    <a class="rd-dialog {{ $thread['unread'] > 0 ? 'is-unread' : '' }}"
                       href="{{ route('user.friend.messages', ['username' => $username, 'friend' => $person['username']]) }}">
                        <x-rd.ava :name="$person['name']" :avatar="$person['avatar']" size="lg" />
                        <span class="rd-dialog__text">
                            <span class="rd-dialog__head">
                                <span class="rd-dialog__name">{{ $person['name'] }}</span>
                                <span class="rd-dialog__login">{{ '@'.$person['username'] }}</span>
                                @if ($latest)
                                    <time class="rd-dialog__time" datetime="{{ $latest->created_at->toIso8601String() }}">{{ $dialogTime($latest->created_at) }}</time>
                                @endif
                            </span>
                            <span class="rd-dialog__preview">
                                @if ($latest)
                                    {{ $preview === '' ? 'Вложение' : \Illuminate\Support\Str::limit($preview, 120) }}
                                @else
                                    Начните диалог
                                @endif
                            </span>
                        </span>
                        @if ($thread['unread'] > 0)
                            <span class="rd-dialog__badge" data-dialog-unread="{{ $thread['unread'] }}">{{ $thread['unread'] }}</span>
                        @endif
                    </a>
                @empty
                    <article class="rd-friends-empty">
                        <span class="rd-friends-empty__icon"><x-rd.icon name="chat" /></span>
                        <h2>Пока нет диалогов</h2>
                        <p>Добавьте друзей, чтобы начать переписку. <a href="{{ route('users', ['username' => $username]) }}">Найти друзей</a></p>
                    </article>
                @endforelse
            </section>

            <x-rd.pagination :paginator="$threads" :paginator-urls="true" />
        </div>
    </div>
@endsection
