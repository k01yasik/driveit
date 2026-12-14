@props(['messagesUrl'])
@php
    $examples = [
        ['icon' => 'comment', 'title' => 'Новый комментарий к записи', 'time' => '5 мин', 'unread' => true],
        ['icon' => 'reply', 'title' => 'Ответ на ваш комментарий', 'time' => '1 ч', 'unread' => true],
        ['icon' => 'heart', 'title' => 'Ваш маршрут понравился', 'time' => '3 ч', 'unread' => false],
        ['icon' => 'calendar', 'title' => 'Запланированный пост опубликован', 'time' => 'Вчера', 'unread' => false],
    ];
@endphp
<div class="rd-header__panel rd-notifications__panel">
    <div class="rd-header__panel-heading">
        <h2>Уведомления <small>Пример</small></h2>
        <button class="rd-header__panel-action" type="button" data-rd-read-examples hidden>Прочитать все</button>
    </div>
    <ul class="rd-header__list">
        @foreach ($examples as $example)
            <li class="rd-notifications__row" @if ($example['unread']) data-rd-example-unread @endif>
                <x-rd.navigation-icon :name="'desktop-' . $example['icon']" :mobile="'mobile-' . $example['icon']" />
                <span>{{ $example['title'] }}</span>
                <span class="rd-notifications__time">{{ $example['time'] }}</span>
            </li>
        @endforeach
    </ul>
    <a class="rd-header__panel-footer" href="{{ $messagesUrl }}">Все уведомления <x-rd.navigation-icon name="desktop-arrow" /></a>
</div>
