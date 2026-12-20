@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @php
        $username = auth()->user()->username;
    @endphp
    <div class="rd-container">
        <div class="rd-author-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('user.profile', ['username' => $username]) }}">Профиль</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Мои посты</span>
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>Мои посты</h1>
                    <p class="rd-section-head__sub">Опубликованные, запланированные и архивные материалы.</p>
                </div>
                <div class="rd-section-head__sort">
                    <a class="rd-btn rd-btn--primary rd-btn--sm" href="{{ route('user.posts.create', $username) }}">
                        <x-rd.icon name="plus" /> Новый пост
                    </a>
                </div>
            </div>

            @forelse ($posts as $post)
                <article class="rd-author-card" data-author-post-row>
                    <div class="rd-author-card__main">
                        <h2 class="rd-author-card__title">{{ $post->name }}</h2>
                        @include('user.posts.status', ['post' => $post])
                    </div>
                    <div class="rd-author-card__actions">
                        @if ($post->isPublished())
                            <a class="rd-btn rd-btn--outline rd-btn--sm" href="{{ route('posts.show', $post->slug) }}">Открыть</a>
                        @endif
                        <a class="rd-btn rd-btn--outline rd-btn--sm" href="{{ route('user.posts.edit', [$username, $post]) }}">
                            <x-rd.icon name="pencil" /> Редактировать
                        </a>
                    </div>
                </article>
            @empty
                <div class="rd-friends-empty" data-author-posts-empty>
                    <span class="rd-friends-empty__icon"><x-rd.icon name="doc" /></span>
                    <h2>У вас пока нет постов.</h2>
                    <p>Создайте первый пост — он появится здесь, а опубликованные материалы станут видны в ленте.</p>
                    <a class="rd-btn rd-btn--primary" href="{{ route('user.posts.create', $username) }}">
                        <x-rd.icon name="plus" /> Новый пост
                    </a>
                </div>
            @endforelse

            <x-rd.pagination :paginator="$posts" :paginator-urls="true" />
        </div>
    </div>
@endsection
