@props(['type' => null])
@php
    // Иконки меню лежат картинками в images/rd/navigation: у части типов есть
    // отдельный мобильный вариант, у profile — один общий файл.
    $icons = [
        'comment' => ['desktop-comment', 'mobile-comment'],
        'reply' => ['desktop-reply', 'mobile-reply'],
        'rating' => ['desktop-heart', 'mobile-heart'],
        'maintenance' => ['desktop-calendar', 'mobile-calendar'],
        'message' => ['desktop-envelope', 'mobile-envelope'],
        'friend' => ['profile', null],
    ];
    [$name, $mobile] = $icons[$type] ?? $icons['comment'];
@endphp
<x-rd.navigation-icon :name="$name" :mobile="$mobile" />
