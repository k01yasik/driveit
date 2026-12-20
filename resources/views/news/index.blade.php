@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <section class="rd-news-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('page.home') }}">Главная</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ __('News') }}</span>
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>{{ __('News') }}</h1>
                </div>
            </div>

            @forelse ($news as $item)
                <article class="rd-news-card">
                    <h2>{{ $item->title }}</h2>
                    <p class="rd-news-card__lead">{{ $item->description }}</p>
                    <div class="rd-news-card__body">{!! nl2br(e($item->body)) !!}</div>
                </article>
            @empty
                <div class="rd-news-empty">
                    <p>{{ __('No news yet') }}</p>
                </div>
            @endforelse

            <x-rd.pagination :paginator="$news" :paginator-urls="true" />
        </section>
    </div>
@endsection
