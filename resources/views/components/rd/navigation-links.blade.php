@props(['active' => '', 'mobile' => false])
@php
    $links = [
        ['name' => 'home', 'label' => 'Главная', 'icon' => 'home', 'url' => route('page.home')],
        ['name' => 'journal', 'label' => 'Бортжурналы', 'icon' => 'car', 'url' => route('category.show', ['category' => 'journal'])],
        ['name' => 'routes', 'label' => 'Маршруты', 'icon' => 'pin', 'url' => route('category.show', ['category' => 'routes'])],
        ['name' => 'posts', 'label' => 'Посты', 'icon' => 'posts', 'url' => route('posts.index')],
    ];
@endphp
@foreach ($links as $link)
    <a class="rd-nav__item {{ $active === $link['name'] ? 'is-active' : '' }}" href="{{ $link['url'] }}" @if ($active === $link['name']) aria-current="page" @endif>
        <x-rd.navigation-icon :name="($mobile ? 'mobile-' : '') . $link['icon']" />{{ $link['label'] }}
    </a>
@endforeach
