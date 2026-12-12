@props(['sections' => collect(), 'active' => 'home'])
{{-- Плитки-фильтры по макету: Все записи, Статьи, Бортжурналы, Маршруты, Посты --}}
@php
    $order = ['articles' => 1, 'journal' => 2, 'routes' => 3];
    $tiles = collect($sections)
        ->sortBy(fn ($section) => $order[$section->name] ?? 9)
        ->values();
@endphp
<div class="rd-tabs">
    <a class="rd-tab {{ $active === 'home' ? 'is-active' : '' }}" href="{{ route('page.home') }}">
        <x-rd.icon name="home" />Все записи
    </a>
    @foreach ($tiles as $section)
        <a class="rd-tab {{ $active === $section->name ? 'is-active' : '' }}"
           href="{{ route('category.show', ['category' => $section->name]) }}">
            <x-rd.section-icon :slug="$section->name" />{{ $section->displayName }}
        </a>
    @endforeach
    <a class="rd-tab {{ $active === 'posts' ? 'is-active' : '' }}" href="{{ route('posts.index') }}">
        <x-rd.icon name="chat" />Посты
    </a>
</div>
