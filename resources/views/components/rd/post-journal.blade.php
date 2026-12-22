@props(['post' => [], 'type' => null, 'readTime' => null, 'highlight' => null, 'vote' => false, 'periodVotes' => null])
@inject('searchHighlighter', 'App\Services\SearchHighlighter')
@php
    $url = route('posts.show', ['slug' => $post['slug']]);
    // имя автора из профиля («Михаил Орлов»), иначе логин
    $author = $post['rd_author'] ?? ($post['user']['username'] ?? '');
    $initials = $post['rd_author_initials'] ?? '';
    $avatar = $post['user']['profile']['avatar'] ?? null;
    $label = $post['rd_type_label'] ?? $type ?? ($post['categories'][0]['displayname'] ?? null);
    $date = $post['rd_date'] ?? ($post['date_published'] ?? '');
    $readTime ??= ($post['rd_reading'] ?? 0) > 0 ? $post['rd_reading'] : null;
    $excerpt = \Illuminate\Support\Str::limit(strip_tags((string) ($post['caption'] ?? '')), 220);
@endphp
<article class="rd-card rd-card--journal {{ empty($post['image_path']) ? 'rd-card--no-media' : '' }} {{ ($post['rd_type_slug'] ?? '') === 'routes' ? 'rd-card--route' : '' }}" data-post-id="{{ $post['id'] ?? '' }}" data-post-stats="{{ route('posts.stats') }}">
    <header class="rd-card__head">
        <x-rd.ava :name="$author" :initials="$initials" :avatar="$avatar" />
        <span class="rd-card__author">
            <a href="{{ route('user.profile', ['username' => $post['user']['username'] ?? $author]) }}">{{ $author }}</a>
            @if ($label)
                <span class="rd-card__type">{{ $label }}@if (!empty($post['rd_type_note'] ?? $post['rd_category'])) · {{ $post['rd_type_note'] ?? $post['rd_category'] }}@endif</span>
            @endif
        </span>
        <time class="rd-card__date" datetime="{{ $post['published_raw'] ?? '' }}">{{ $date }}</time>
        <details class="rd-card__menu">
            <summary aria-label="Действия с записью"><x-rd.icon name="dots" /></summary>
            <div class="rd-dropdown">
                <a href="{{ $url }}">Открыть запись</a>
                @if (auth()->id() && auth()->id() === ($post['user']['id'] ?? null))
                    <a href="{{ route('user.posts.edit', ['username' => auth()->user()->username, 'post' => $post['id']]) }}">Редактировать</a>
                @endif
            </div>
        </details>
    </header>

    <h3 class="rd-card__title"><a href="{{ $url }}">@if ($highlight){!! $searchHighlighter->highlight($post['name'], $highlight) !!}@else{{ $post['name'] }}@endif</a></h3>

    <div class="rd-card__body">
        @if (!empty($post['image_path']))
            <a class="rd-card__media" href="{{ $url }}" tabindex="-1" aria-hidden="true">
                <img src="{{ $post['image_path'] }}" alt="{{ $post['name'] }}" loading="lazy" width="840" height="296">
            </a>
        @endif
        <div class="rd-card__text">
            <p class="rd-card__excerpt">@if ($highlight){!! $searchHighlighter->highlight($excerpt, $highlight) !!}@else{{ $excerpt }}@endif</p>
            @if (!empty($post['rd_route_cities']) || !empty($post['rd_route_length']))
                <p class="rd-card__route">
                    {{ $post['rd_route_cities'] ?? '' }}@if (!empty($post['rd_route_length'])) · {{ $post['rd_route_length'] }}@endif @if (!empty($post['rd_route_duration'])) · {{ $post['rd_route_duration'] }}@endif
                </p>
            @endif
            <div class="rd-metrics">
                <span class="rd-metrics__item"><x-rd.icon name="eye" /><span class="rd-sr">Просмотры: </span><span data-stat="views">{{ $post['views'] ?? 0 }}</span></span>
                @if ($vote)
                    <x-rd.post-vote :post="$post" />
                @else
                    <span class="rd-metrics__item"><x-rd.icon name="thumb" /><span class="rd-sr">Нравится: </span><span data-stat="likes">{{ $post['rd_likes'] ?? 0 }}</span></span>
                @endif
                <span class="rd-metrics__item"><x-rd.icon name="comment" /><span class="rd-sr">Комментарии: </span><span data-stat="comments">{{ $post['rd_comments'] ?? 0 }}</span></span>
                @if ($periodVotes !== null)
                    <span class="rd-metrics__item rd-best-period-votes">{{ __('Votes in this period: :count', ['count' => $periodVotes]) }}</span>
                @endif
            </div>
            {{-- кнопка живёт в правой колонке карточки, как в макете --}}
            <footer class="rd-card__foot">
                <a class="rd-cta" href="{{ $url }}">Читать далее <x-rd.icon name="arrow-right" /></a>
            </footer>
        </div>
    </div>
</article>
