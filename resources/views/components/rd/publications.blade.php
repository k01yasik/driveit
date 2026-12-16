@props(['username' => null, 'counts' => []])
{{-- «Мои публикации»: три статуса с реальными счётчиками публикаций пользователя. --}}
@php
    $rows = [
        ['icon' => 'file', 'label' => 'Опубликовано', 'count' => (int) ($counts['published'] ?? 0)],
        ['icon' => 'pencil', 'label' => 'Черновики', 'count' => (int) ($counts['drafts'] ?? 0)],
        ['icon' => 'calendar', 'label' => 'Запланировано', 'count' => (int) ($counts['scheduled'] ?? 0)],
    ];
@endphp
<section class="rd-panel rd-panel--publications">
    <div class="rd-publications">
        <h2 class="rd-publications__title">Мои публикации</h2>
        <div class="rd-publications__list">
            @foreach ($rows as $row)
                <div class="rd-publications__item">
                    <x-rd.icon :name="$row['icon']" />
                    <span class="rd-publications__name">{{ $row['label'] }}</span>
                    <span class="rd-publications__count">{{ $row['count'] }}</span>
                </div>
            @endforeach
        </div>
        @if (!empty($username))
            <a class="rd-publications__btn" href="{{ route('user.posts.index', ['username' => $username]) }}">
                <x-rd.icon name="file-sm" />Управлять постами
            </a>
        @endif
    </div>
    <img class="rd-publications__decor" src="/images/rd/shapes/publications-firs.svg" alt="" aria-hidden="true" width="330" height="64">
</section>
