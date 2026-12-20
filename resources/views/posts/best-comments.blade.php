@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <div class="rd-listing-page rd-best-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('page.home') }}">Главная</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ $breadcrumb }}</span>
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>{{ $breadcrumb }}</h1>
                    <p class="rd-section-head__sub">
                        @if (count($posts) > 0)
                            Записей: {{ count($posts) }} · рейтинг по комментариям за месяц.
                        @else
                            Рейтинг по комментариям за месяц.
                        @endif
                    </p>
                </div>
            </div>

            @if (count($posts) === 0)
                <article class="rd-card rd-listing-empty rd-best-empty">
                    <p>Пока нет записей в рейтинге.</p>
                    <a class="rd-btn rd-btn--primary" href="{{ route('posts.index') }}">Все посты</a>
                </article>
            @else
                <div class="rd-best-list">
                    @foreach ($posts as $post)
                        @if (($post['rd_variant'] ?? 'journal') === 'article')
                            <x-rd.post-article :post="$post" :vote="true" />
                        @else
                            <x-rd.post-journal :post="$post" :type="$post['rd_type'] ?? null" :vote="true" />
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
