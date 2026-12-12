@props(['slug' => ''])
@php
    $icon = match ($slug) {
        'auto', 'auto-reviews' => 'car',
        'auto-repairs', 'moto-repairs' => 'key',
        'car-care', 'moto-care' => 'star',
        'car-device' => 'gear',
        'auto-tips-for-begining' => 'users',
        'moto', 'moto-reviews' => 'moto',
        'law' => 'doc',
        'helpful' => 'star',
        'routes' => 'pin',
        'journal' => 'doc',
        default => 'tag',
    };
@endphp
<x-rd.icon :name="$icon" />
