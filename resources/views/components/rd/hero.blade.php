@props(['createUrl' => null])
@php
    $createUrl ??= auth()->check()
        ? route('user.posts.create', ['username' => auth()->user()->username])
        : route('register');
@endphp
<section class="rd-hero">
    <img class="rd-hero__photo" src="{{ asset('images/rd/photo/hero-mountains.webp') }}" width="1536" height="864" alt="" fetchpriority="high">

    <div class="rd-container rd-hero__inner">
        <h1 class="rd-hero__title">DriveIt — сообщество<br> автомобилистов</h1>
        <p class="rd-hero__subtitle">Бортжурналы, маршруты, статьи и опыт<br> реальных водителей.</p>
        <div class="rd-hero__actions">
            <a class="rd-btn rd-btn--primary" href="{{ $createUrl }}">
                <img src="{{ asset('images/rd/svg/hero-create.svg') }}" width="20" height="20" alt="">
                Создать пост
            </a>
            <a class="rd-btn rd-btn--ghost" href="{{ route('page.about') }}">
                <img src="{{ asset('images/rd/svg/hero-about.svg') }}" width="20" height="20" alt="">
                О сообществе
            </a>
        </div>
    </div>
</section>
<picture class="rd-hero-edge" aria-hidden="true">
    <source media="(max-width: 408px)" srcset="{{ asset('images/rd/svg/hero-edge-mobile.svg') }}">
    <source media="(max-width: 600px)" srcset="{{ asset('images/rd/svg/hero-edge-mobile-wide.svg') }}">
    <img src="{{ asset('images/rd/svg/hero-edge-desktop.svg') }}" width="1200" height="53" alt="">
</picture>
