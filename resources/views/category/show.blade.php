@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @php
        $currentCategory = end($categories);
        $categoryTitle = $currentCategory['displayname'] ?? '';
        $descriptions = [
            'journal' => 'Бортжурналы участников DriveIt: поездки, обслуживание и опыт владения автомобилем.',
            'routes' => 'Маршруты и поездки участников DriveIt: куда съездить и что посмотреть в пути.',
        ];
        $subtitle = $descriptions[$categoryName] ?? 'Публикации раздела «' . $categoryTitle . '».';
    @endphp
    <div class="rd-container">
        <div class="rd-listing-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('page.home') }}">Главная</a>
                @foreach ($categories as $category)
                    <span aria-hidden="true">/</span>
                    @if ($loop->last)
                        <span aria-current="page">{{ $category['displayname'] }}</span>
                    @else
                        <a href="{{ route('category.show', ['category' => $category['name']]) }}">{{ $category['displayname'] }}</a>
                    @endif
                @endforeach
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>{{ $categoryTitle }}</h1>
                    <p class="rd-section-head__sub">
                        @if ($posts->total() > 0)
                            {{ $subtitle }} Записей: {{ $posts->total() }}.
                        @else
                            {{ $subtitle }}
                        @endif
                    </p>
                </div>
            </div>

            @forelse ($posts as $post)
                @if (($post['rd_variant'] ?? 'journal') === 'article')
                    <x-rd.post-article :post="$post" />
                @else
                    <x-rd.post-journal :post="$post" :type="$post['rd_type'] ?? null" />
                @endif
            @empty
                <article class="rd-card rd-listing-empty">
                    <p>В этом разделе пока нет записей.</p>
                    <a class="rd-btn rd-btn--primary" href="{{ route('posts.index') }}">Все посты</a>
                </article>
            @endforelse

            <x-rd.pagination
                :paginator="$posts"
                first-route="category.show"
                page-route="category.paginate"
                :route-parameters="['category' => $categoryName]" />
        </div>
    </div>
@endsection
