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
                        @if ($posts->total() > 0)
                            Записей: {{ $posts->total() }} · рейтинг сообщества DriveIt.
                        @else
                            Рейтинг сообщества DriveIt.
                        @endif
                    </p>
                </div>
            </div>

            @if (isset($ratingPeriod) || request()->routeIs('posts.rated', 'best.rated.paginate'))
                @include('posts.partials.rating-periods')
            @endif

            @if ($posts->isEmpty())
                <article class="rd-card rd-listing-empty rd-best-empty">
                    <p>{{ isset($ratingPeriod) ? __('No votes in this period') : 'Пока нет записей в рейтинге.' }}</p>
                    <a class="rd-btn rd-btn--primary" href="{{ route('posts.index') }}">Все посты</a>
                </article>
            @else
                <div class="rd-best-list">
                    @foreach ($posts as $post)
                        @if (($post['rd_variant'] ?? 'journal') === 'article')
                            <x-rd.post-article :post="$post" :vote="true" :period-votes="$post['period_rating_count'] ?? null" />
                        @else
                            <x-rd.post-journal :post="$post" :type="$post['rd_type'] ?? null" :vote="true" :period-votes="$post['period_rating_count'] ?? null" />
                        @endif
                    @endforeach
                </div>
            @endif

            @if (isset($ratingPeriod))
                <x-rd.pagination :paginator="$posts" :paginator-urls="true" />
            @else
                <x-rd.pagination
                    :paginator="$posts"
                    :first-route="$rankingRoute ?? 'posts.rated'"
                    :page-route="$rankingPageRoute ?? 'best.rated.paginate'" />
            @endif
        </div>
    </div>
@endsection
