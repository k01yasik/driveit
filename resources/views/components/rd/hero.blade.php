@props(['createUrl' => null])
@php
    $createUrl ??= auth()->check()
        ? route('user.posts.create', ['username' => auth()->user()->username])
        : route('register');
@endphp
<section class="rd-hero">
    <div class="rd-hero__photo" aria-hidden="true"></div>

    <div class="rd-container rd-hero__inner">
        <h1 class="rd-hero__title">Drive<span>It</span> — сообщество автомобилистов
            <svg class="rd-hero__strokes" viewBox="0 0 74 54" aria-hidden="true">
                <g stroke="#f26a21" stroke-width="7" stroke-linecap="round" fill="none">
                    <path d="M5 47 26 8" />
                    <path d="M31 47 52 8" />
                    <path d="M57 47 70 23" />
                </g>
            </svg>
        </h1>
        <p class="rd-hero__subtitle">Бортжурналы, маршруты, статьи и опыт реальных водителей.</p>
        <div class="rd-hero__actions">
            <a class="rd-btn rd-btn--primary" href="{{ $createUrl }}"><x-rd.icon name="pencil" />Создать пост</a>
            <a class="rd-btn rd-btn--ghost" href="{{ route('page.about') }}"><x-rd.icon name="users" />О сообществе</a>
        </div>
    </div>

    <svg class="rd-hero__mountains" viewBox="0 0 1440 190" preserveAspectRatio="none" aria-hidden="true">
        <path fill="rgba(255,255,255,.05)" d="M0 190V92l150-62 120 72 130-86 160 94 120-56 150 82 140-68 130 64 120-50 120 60v46z" />
        <path fill="rgba(246,243,239,.10)" d="M0 190v-54l150-58 120 68 130-82 160 90 120-52 150 78 140-64 130 60 120-46 120 56v54z" />
    </svg>

    <svg class="rd-hero__wave" viewBox="0 0 1440 46" preserveAspectRatio="none" aria-hidden="true">
        <path fill="#f6f3ef" d="M0 46V20C160 4 300 40 470 32s300-28 480-16 290 26 490 12v18z" />
    </svg>
</section>
