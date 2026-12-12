@props(['user' => []])
@php
    $short = function (int $number): string {
        if ($number >= 1000000) { return rtrim(rtrim(number_format($number / 1000000, 1, '.', ''), '0'), '.') . 'M'; }
        if ($number >= 1000) { return rtrim(rtrim(number_format($number / 1000, 1, '.', ''), '0'), '.') . 'K'; }
        return (string) $number;
    };
@endphp
<section class="rd-panel rd-panel--profile">
    <div class="rd-panel__cover" aria-hidden="true"></div>

    <div class="rd-panel__body">
        <div class="rd-panel__top">
            <a href="{{ route('user.profile', ['username' => $user['username']]) }}" class="rd-panel__avatar" aria-label="Мой профиль">
                <x-rd.ava :name="$user['name'] ?? $user['username'] ?? ''" :avatar="$user['avatar'] ?? null" size="lg" />
            </a>
            <div class="rd-panel__id">
                <strong>{{ $user['name'] ?? $user['username'] ?? '' }}</strong>
                <span>Участник с {{ $user['memberSince'] ?? '' }} года</span>
            </div>
            <a class="rd-panel__gear" href="{{ route('user.settings', ['username' => $user['username'] ?? '']) }}" aria-label="Настройки профиля">
                <x-rd.icon name="gear" />
            </a>
        </div>

        <ul class="rd-stats">
            <li class="rd-stats__item"><b class="rd-stats__value">{{ $short((int) ($user['posts'] ?? 0)) }}</b><span class="rd-stats__label">постов</span></li>
            <li class="rd-stats__item"><b class="rd-stats__value">{{ $short((int) ($user['comments'] ?? 0)) }}</b><span class="rd-stats__label">комментариев</span></li>
            <li class="rd-stats__item"><b class="rd-stats__value">{{ $short((int) ($user['views'] ?? 0)) }}</b><span class="rd-stats__label">просмотров</span></li>
        </ul>
    </div>
</section>
