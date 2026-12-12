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
        <h1 class="rd-hero__title">DriveIt — сообщество автомобилистов<svg class="rd-hero__strokes" viewBox="0 0 36 38" aria-hidden="true"><path d="m4 18 9-14M10 26l17-8M14 35l18 1" /></svg></h1>
        <p class="rd-hero__subtitle">Бортжурналы, маршруты, статьи и опыт реальных водителей.</p>
        <div class="rd-hero__actions">
            <a class="rd-btn rd-btn--primary" href="{{ $createUrl }}"><x-rd.icon name="pencil" />Создать пост</a>
            <a class="rd-btn rd-btn--ghost" href="{{ route('page.about') }}"><x-rd.icon name="users" />О сообществе</a>
        </div>
    </div>
</section>
