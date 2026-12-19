@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <div class="rd-listing-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('page.home') }}">Главная</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Посты</span>
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>Посты</h1>
                    <p class="rd-section-head__sub">
                        @if ($posts->total() > 0)
                            Записей: {{ $posts->total() }} · статьи, бортжурналы и маршруты участников DriveIt.
                        @else
                            Статьи, бортжурналы и маршруты участников DriveIt.
                        @endif
                    </p>
                </div>
                @auth
                    @if (auth()->user()->hasVerifiedEmail())
                        <div class="rd-section-head__sort">
                            <a class="rd-btn rd-btn--primary rd-btn--sm" href="{{ route('user.posts.create', auth()->user()->username) }}">
                                <x-rd.icon name="plus" /> Новый пост
                            </a>
                        </div>
                    @endif
                @endauth
            </div>

            @forelse ($posts as $post)
                @if (($post['rd_variant'] ?? 'journal') === 'article')
                    <x-rd.post-article :post="$post" />
                @else
                    <x-rd.post-journal :post="$post" :type="$post['rd_type'] ?? null" />
                @endif
            @empty
                <article class="rd-card rd-listing-empty">
                    <p>Пока нет опубликованных записей.</p>
                    <a class="rd-btn rd-btn--primary" href="{{ route('page.home') }}">На главную</a>
                </article>
            @endforelse

            <x-rd.pagination :paginator="$posts" first-route="posts.index" page-route="posts.paginate" />
        </div>
    </div>
@endsection
