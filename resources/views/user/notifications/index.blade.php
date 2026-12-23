@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <div class="rd-notification-page">
            <div class="rd-section-head">
                <div>
                    <h2>Уведомления</h2>
                    <p class="rd-section-head__sub">Последние события вашего аккаунта.</p>
                </div>
                <div class="rd-section-head__sort">
                    @if ($unread > 0)
                        <form class="rd-notifications__read-all" method="POST" action="{{ route('user.notifications.read-all', ['username' => $username]) }}">
                            @csrf
                            <button class="rd-btn rd-btn--primary rd-btn--sm" type="submit">Прочитать все</button>
                        </form>
                    @endif
                    <a class="rd-btn rd-btn--ghost rd-btn--sm" href="{{ route('user.profile', ['username' => $username]) }}">
                        В профиль
                    </a>
                </div>
            </div>

            @forelse ($notifications as $item)
                @php($data = $item->data)
                <article class="rd-notification {{ $item->read_at === null ? 'is-unread' : '' }}">
                    <span class="rd-notification__icon"><x-rd.notification-icon :type="$data['icon'] ?? null" /></span>
                    <div class="rd-notification__text">
                        <h3 class="rd-notification__title">
                            <a href="{{ route('user.notifications.show', ['username' => $username, 'notification' => $item->id]) }}">{{ $data['title'] ?? 'Уведомление' }}</a>
                        </h3>
                        <p class="rd-notification__body">{{ $data['body'] ?? '' }}</p>
                    </div>
                    @if ($item->read_at === null)
                        <span class="rd-sr">Непрочитанное уведомление</span>
                    @endif
                    {{-- точка есть у всех карточек, у прочитанных скрыта: колонка времени выровнена --}}
                    <span class="rd-notification__dot @if ($item->read_at !== null) rd-notification__dot--empty @endif" aria-hidden="true"></span>
                    <time class="rd-notification__time" datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->diffForHumans() }}</time>
                </article>
            @empty
                <article class="rd-card">
                    <p>Пока нет уведомлений.</p>
                </article>
            @endforelse

            <x-rd.pagination :paginator="$notifications" :paginator-urls="true" />
        </div>
    </div>
@endsection
