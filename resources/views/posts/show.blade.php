@extends('layouts.rd', ['hideHero' => true])

@push('head')
    <link rel="amphtml" href="{{ route('amp.show', ['slug' => $post['slug']]) }}">
    <x-schema.post :username="$post['user']['username']" :postname="$post['name']" :description="$post['description']"
        :image="$post['image_path']" :slug="$post['slug']" :published="$post['published_at_iso'] ?? null" :updated="$post['updated_at']" />
    <x-schema.post-breadcrumbs />
@endpush

@section('content')
    @php
        $author = $post['rd_author'] ?? ($post['user']['username'] ?? '');
        $authorUsername = $post['user']['username'] ?? '';
        $avatar = $post['user']['profile']['avatar'] ?? null;
        $typeSlug = $post['rd_type_slug'] ?? null;
        $typeTitle = $post['rd_type'] ?? null;
        $typeLabel = $post['rd_type_label'] ?? $typeTitle;
        $subCategory = collect($post['categories'] ?? [])->first(fn ($category) => $category['name'] !== $typeSlug);
        $carName = !empty($post['car'])
            ? trim(($post['car']['make'] ?? '') . ' ' . ($post['car']['model'] ?? ''))
            : null;
        $readTime = max(1, (int) ($post['reading_time'] ?? 0));
        $shareUrl = route('posts.show', ['slug' => $post['slug']]);
    @endphp
    <div class="rd-container">
        <div class="rd-post-page">
        <article class="rd-post" data-post-id="{{ $post['id'] }}" data-post-stats="{{ route('posts.stats') }}" @auth data-id="{{ $post['id'] }}" @endauth>
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('page.home') }}">Главная</a>
                <span aria-hidden="true">/</span>
                @if ($typeSlug && $typeTitle)
                    <a href="{{ route('category.show', ['category' => $typeSlug]) }}">{{ $typeTitle }}</a>
                @else
                    <a href="{{ route('posts.index') }}">Посты</a>
                @endif
            </nav>

            <header class="rd-post-head">
                <div class="rd-badges">
                    @if ($typeLabel && $typeSlug)
                        <a class="rd-badge rd-badge--orange" href="{{ route('category.show', ['category' => $typeSlug]) }}">{{ $typeLabel }}</a>
                    @endif
                    @if ($subCategory)
                        <a class="rd-badge" href="{{ route('category.show', ['category' => $subCategory['name']]) }}">{{ $subCategory['displayname'] }}</a>
                    @endif
                    @if ($carName)
                        <span class="rd-badge rd-post-car"><x-rd.icon name="car" /> {{ $carName }}</span>
                    @endif
                </div>

                <h1 class="rd-post-title">{{ $post['name'] }}</h1>

                <div class="rd-post-meta">
                    <a class="rd-post-author" href="{{ route('user.profile', ['username' => $authorUsername]) }}">
                        <x-rd.ava :name="$author" :avatar="$avatar" />
                        <span class="rd-post-author__text">
                            <strong>{{ $author }}</strong>
                            <span>{{ '@' . $authorUsername }}</span>
                        </span>
                    </a>
                    <span class="rd-post-meta__item">
                        <x-rd.icon name="calendar" />
                        <time datetime="{{ $post['published_raw'] ?? '' }}">{{ $post['rd_date'] ?? $post['date_published'] }}</time>
                    </span>
                    <span class="rd-post-meta__item"><x-rd.icon name="clock" />{{ $readTime }} мин чтения</span>
                </div>
            </header>

            @if (!empty($post['image_path']))
                <figure class="rd-post-cover">
                    <img src="{{ $post['image_path'] }}" alt="{{ $post['name'] }}" fetchpriority="high" decoding="async">
                </figure>
            @endif

            <div class="rd-post-bar">
                <div class="rd-metrics rd-post-bar__metrics">
                    <span class="rd-metrics__item">
                        <x-rd.icon name="eye" /><span class="rd-sr">Просмотры: </span><span data-stat="views">{{ $post['views'] }}</span>
                    </span>
                    <x-rd.post-vote :post="$post" />
                    <a class="rd-metrics__item rd-post-bar__comments" href="#comments">
                        <x-rd.icon name="comment" /><span class="rd-sr">Комментарии: </span><span data-stat="comments">{{ $post['comments_count'] }}</span>
                    </a>
                </div>
                <x-rd.share :url="$shareUrl" :title="$post['name']" />
            </div>

            @if (!empty($post['rd_route_cities']) || !empty($post['rd_route_length']) || !empty($post['rd_route_duration']) || !empty($post['rd_route_region']) || !empty($post['rd_route_road_type']))
                <section class="rd-route-facts" aria-label="Характеристики маршрута">
                    <h2 class="rd-route-facts__title">Характеристики маршрута</h2>
                    <dl class="rd-route-facts__list">
                        @if (!empty($post['rd_route_cities']))
                            <div><dt>Точки</dt><dd>{{ $post['rd_route_cities'] }}</dd></div>
                        @endif
                        @if (!empty($post['rd_route_length']))
                            <div><dt>Длина</dt><dd>{{ $post['rd_route_length'] }}</dd></div>
                        @endif
                        @if (!empty($post['rd_route_duration']))
                            <div><dt>В пути</dt><dd>{{ $post['rd_route_duration'] }}</dd></div>
                        @endif
                        @if (!empty($post['rd_route_region']))
                            <div><dt>Регион</dt><dd>{{ $post['rd_route_region'] }}</dd></div>
                        @endif
                        @if (!empty($post['rd_route_road_type']))
                            <div><dt>Дорога</dt><dd>{{ $post['rd_route_road_type'] }}</dd></div>
                        @endif
                    </dl>
                </section>
            @endif

            @php
                $routeCoordinatesRaw = (string) data_get($post, 'route_data.coordinates', '');
                $routePoints = collect(explode(';', $routeCoordinatesRaw))->map(function ($part) {
                    $pair = array_map('trim', explode(',', $part));
                    return count($pair) === 2 && is_numeric($pair[0]) && is_numeric($pair[1])
                        ? [(float) $pair[0], (float) $pair[1]] : null;
                })->filter()->values();
            @endphp
            @if ($routePoints->isNotEmpty())
                <section class="rd-route-map" aria-label="Карта маршрута">
                    <h2 class="rd-route-facts__title">Карта маршрута</h2>
                    <div id="rd-route-map" style="height: 360px; border-radius: 16px;"></div>
                </section>
                @push('head')
                    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
                    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
                @endpush
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        if (typeof L === 'undefined') return;
                        var points = @json($routePoints);
                        var map = L.map('rd-route-map').setView(points[0], 7);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '&copy; OpenStreetMap contributors'
                        }).addTo(map);
                        if (points.length > 1) {
                            L.polyline(points, {color: '#2563eb', weight: 4}).addTo(map);
                        }
                        points.forEach(function (point, index) {
                            L.marker(point).addTo(map).bindPopup(index === 0 ? 'Начало' : (index === points.length - 1 ? 'Финиш' : 'Точка'));
                        });
                        map.fitBounds(points, {padding: [30, 30]});
                    });
                </script>
            @endif

            <div class="rd-post-body">
                {!! $post['body'] !!}
            </div>

            <div class="rd-post-foot">
                <x-rd.share :url="$shareUrl" :title="$post['name']" />
                @auth
                    @if (auth()->id() !== (int) ($post['user']['id'] ?? 0))
                        <x-report-form type="post" :id="$post['id']"/>
                    @endif
                @endauth
            </div>
        </article>

        @include('components.suggests')
        <section class="rd-post-comments" id="comments" aria-labelledby="comments-title">
            <div class="rd-section-head">
                <div>
                    <h2 id="comments-title">Комментарии <span class="rd-post-comments__count">{{ $post['comments_count'] }}</span></h2>
                    <p class="rd-section-head__sub">
                        {{ $post['comments_count'] > 0 ? 'Обсуждение записи.' : 'Пока никто не комментировал — будьте первым.' }}
                    </p>
                </div>
            </div>

            @if (session('comment_status'))
                <p class="rd-post-flash" role="status">{{ session('comment_status') }}</p>
            @endif
            @if (session('report_status'))
                <p class="rd-post-flash" role="status">{{ session('report_status') }}</p>
            @endif
            @if ($errors->any())
                <ul class="rd-profile-hero__errors" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            @if ($sortedComments)
                <div class="comments-wrapper rd-comments">
                    @foreach ($sortedComments as $comment)
                        @include('components.comment', ['comment' => $comment])
                    @endforeach
                </div>
            @else
                <div class="comments-wrapper rd-comments">
                    <div class="empty-comments rd-card rd-post-empty">Комментариев пока нет.</div>
                </div>
            @endif

            @auth
                <div class="add-comment-wrapper rd-comment-form" id="add-comment" data-post="{{ $post['id'] }}" data-level="0" data-parent="0" data-username="{{ $authorUsername }}">
                    <label class="rd-sr" for="rd-comment-editor">Текст комментария</label>
                    <div class="rd-comment-form__toolbar" role="toolbar" aria-label="Форматирование комментария">
                        <button type="button" class="rd-comment-form__tool" data-comment-command="bold" aria-label="Жирный текст"><strong>B</strong></button>
                        <button type="button" class="rd-comment-form__tool" data-comment-command="italic" aria-label="Курсив"><em>I</em></button>
                        <button type="button" class="rd-comment-form__tool" data-comment-command="link" aria-label="Вставить ссылку"><x-rd.icon name="link" /></button>
                        <button type="button" class="rd-comment-form__tool" data-comment-command="quote" aria-label="Цитата">«»</button>
                        <button type="button" class="rd-comment-form__tool" data-comment-command="ul" aria-label="Маркированный список">•</button>
                        <button type="button" class="rd-comment-form__tool" data-comment-command="ol" aria-label="Нумерованный список">1.</button>
                        <button type="button" class="rd-comment-form__tool" data-comment-command="image" aria-label="Прикрепить изображение"><x-rd.icon name="image" /></button>
                    </div>
                    <div class="rd-comment-form__editor text-editor-body" id="rd-comment-editor" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Комментарий"></div>
                    <input type="file" id="rd-comment-image" accept="image/jpeg,image/png" hidden>
                    <div class="rd-comment-form__foot">
                        <span class="rd-comment-form__hint">Комментарий появится после проверки модератором.</span>
                        <button type="button" class="rd-btn rd-btn--primary add-comment-button">Отправить</button>
                    </div>
                </div>
            @else
                <div class="rd-card rd-post-guest">
                    <p>Только зарегистрированные пользователи могут оставлять комментарии.</p>
                    <div class="rd-post-guest__actions">
                        <a class="rd-btn rd-btn--primary" href="{{ route('login') }}">Войти</a>
                        <a class="rd-btn rd-btn--outline" href="{{ route('register') }}">Зарегистрироваться</a>
                    </div>
                </div>
            @endauth
        </section>
        </div>
    </div>
@endsection
