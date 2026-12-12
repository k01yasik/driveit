@props(['createUrl' => null])
@php
    $createUrl ??= auth()->check()
        ? route('user.posts.create', ['username' => auth()->user()->username])
        : route('register');
@endphp
<section class="rd-hero">
    <div class="rd-hero__photo" aria-hidden="true"></div>
    <div class="rd-hero__veil" aria-hidden="true"></div>

    <div class="rd-container rd-hero__inner">
        <h1 class="rd-hero__title">DriveIt — сообщество автомобилистов</h1>
        <p class="rd-hero__subtitle">Бортжурналы, маршруты, статьи и опыт реальных водителей.</p>
        <div class="rd-hero__actions">
            <a class="rd-btn rd-btn--primary" href="{{ $createUrl }}"><x-rd.icon name="plus" />Создать пост</a>
            <a class="rd-btn rd-btn--ghost" href="{{ route('page.about') }}">О сообществе</a>
        </div>
    </div>
</section>
