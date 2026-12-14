@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @php($data = $notification->data)
    <div class="rd-container">
        <div class="rd-notification-page">
            <p class="rd-notification-back">
                <a href="{{ route('user.notifications', ['username' => $username]) }}">Все уведомления</a>
            </p>

            <article class="rd-notification rd-notification--full">
                <span class="rd-notification__icon"><x-rd.notification-icon :type="$data['icon'] ?? null" /></span>
                <div class="rd-notification__text">
                    <h1 class="rd-notification__title">{{ $data['title'] ?? 'Уведомление' }}</h1>
                    <p class="rd-notification__body">{{ $data['body'] ?? '' }}</p>
                    <time class="rd-notification__time" datetime="{{ $notification->created_at->toIso8601String() }}">
                        {{ $notification->created_at->diffForHumans() }}
                    </time>
                </div>
            </article>

            @if (!empty($data['url']))
                <p class="rd-notification-actions">
                    <a class="rd-btn rd-btn--primary" href="{{ $data['url'] }}">Перейти</a>
                </p>
            @endif
        </div>
    </div>
@endsection
