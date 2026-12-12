@props(['slug' => ''])
@php
    // иконки разделов по макету: Бортжурналы — машина, Маршруты — метка,
    // Статьи — документ, Посты — диалог
    $icon = match ($slug) {
        'journal' => 'car',
        'routes' => 'pin',
        'articles' => 'file',
        'posts' => 'chat',
        'auto', 'auto-reviews' => 'car',
        'auto-repairs', 'moto-repairs' => 'wrench',
        'car-care', 'moto-care' => 'star',
        'car-device' => 'gear',
        'auto-tips-for-begining' => 'users',
        'moto', 'moto-reviews' => 'moto',
        'law' => 'doc',
        'helpful' => 'star',
        default => 'tag',
    };
@endphp
<x-rd.icon :name="$icon" />
