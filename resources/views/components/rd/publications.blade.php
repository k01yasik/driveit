@props(['username' => null])
{{-- «Мои публикации» по макету: три статуса со счётчиками и кнопка управления записями.
     Числа тестовые, как в макете: отдельная логика подсчёта не заводится. --}}
@php
    $rows = [
        ['icon' => 'file', 'label' => 'Опубликовано', 'count' => 37],
        ['icon' => 'pencil', 'label' => 'Черновики', 'count' => 2],
        ['icon' => 'calendar', 'label' => 'Запланировано', 'count' => 1],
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
                <x-rd.icon name="file" />Управлять постами
            </a>
        @endif
    </div>
    <img class="rd-publications__decor" src="/images/rd/shapes/publications-firs.svg" alt="" aria-hidden="true" width="330" height="64">
</section>
