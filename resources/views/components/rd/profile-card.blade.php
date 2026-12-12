@props(['user' => []])
@php
    $short = function (int $number): string {
        if ($number >= 1000000) { return rtrim(rtrim(number_format($number / 1000000, 1, '.', ''), '0'), '.') . 'M'; }
        if ($number >= 1000) { return rtrim(rtrim(number_format($number / 1000, 1, '.', ''), '0'), '.') . 'K'; }
        return (string) $number;
    };
@endphp
<section class="rd-panel rd-panel--profile">
    <div class="rd-panel__cover">
        <svg viewBox="0 0 336 82" preserveAspectRatio="none" aria-hidden="true">
            <path fill="rgba(255,255,255,.10)" d="M0 82V46l44-22 32 20 34-26 40 30 30-16 36 22 34-18 30 16 26-12v42z" />
            <circle cx="272" cy="20" r="12" fill="rgba(242,106,33,.55)" />
        </svg>
    </div>

    <div class="rd-panel__body">
        <div class="rd-panel__top">
            <x-rd.ava :name="$user['username'] ?? ''" :avatar="$user['avatar'] ?? null" size="lg" />
            <a class="rd-panel__gear" href="{{ route('user.settings', ['username' => $user['username'] ?? '']) }}" aria-label="Настройки профиля">
                <x-rd.icon name="gear" />
            </a>
        </div>

        <div class="rd-panel__id" style="margin-top:10px">
            <strong>{{ $user['username'] ?? '' }}</strong>
            <span>Участник с {{ $user['memberSince'] ?? '' }} года</span>
        </div>

        <ul class="rd-stats">
            <li><b>{{ $short((int) ($user['posts'] ?? 0)) }}</b><span>постов</span></li>
            <li><b>{{ $short((int) ($user['comments'] ?? 0)) }}</b><span>комментариев</span></li>
            <li><b>{{ $short((int) ($user['views'] ?? 0)) }}</b><span>просмотров</span></li>
        </ul>
    </div>
</section>
