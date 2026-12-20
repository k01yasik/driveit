@props(['post' => [], 'readTime' => null, 'highlight' => null, 'vote' => false, 'periodVotes' => null])
@inject('searchHighlighter', 'App\Services\SearchHighlighter')
@php
    $url = route('posts.show', ['slug' => $post['slug']]);
    $badges = collect([$post['rd_type_label'] ?? $post['rd_type'] ?? null, $post['rd_category'] ?? null])->filter()->unique()->values();
    $readTime ??= max(1, (int) ($post['rd_reading'] ?? 1));
    $date = $post['rd_date'] ?? ($post['date_published'] ?? '');
    $excerpt = \Illuminate\Support\Str::limit(strip_tags((string) ($post['caption'] ?? '')), 200);
@endphp
<article class="rd-card rd-card--article {{ empty($post['image_path']) ? 'rd-card--no-media' : '' }}">
    <div class="rd-card__text">
        @if ($badges->isNotEmpty())
            <div class="rd-badges">
                @foreach ($badges as $badge)
                    <span class="rd-badge {{ $loop->first ? 'rd-badge--orange' : '' }}">{{ $badge }}</span>
                @endforeach
            </div>
        @endif
        <h3 class="rd-card__title"><a href="{{ $url }}">@if ($highlight){!! $searchHighlighter->highlight($post['name'], $highlight) !!}@else{{ $post['name'] }}@endif</a></h3>
        <p class="rd-card__excerpt">@if ($highlight){!! $searchHighlighter->highlight($excerpt, $highlight) !!}@else{{ $excerpt }}@endif</p>
        @if ($vote)
            <div class="rd-metrics">
                <span class="rd-metrics__item"><x-rd.icon name="eye" /><span class="rd-sr">Просмотры: </span><span data-stat="views">{{ $post['views'] ?? 0 }}</span></span>
                <x-rd.post-vote :post="$post" />
                <span class="rd-metrics__item"><x-rd.icon name="comment" /><span class="rd-sr">Комментарии: </span><span data-stat="comments">{{ $post['rd_comments'] ?? 0 }}</span></span>
                @if ($periodVotes !== null)
                    <span class="rd-metrics__item rd-best-period-votes">{{ __('Votes in this period: :count', ['count' => $periodVotes]) }}</span>
                @endif
            </div>
        @endif
        <div class="rd-metrics rd-metrics--meta">
            <span class="rd-metrics__item"><x-rd.icon name="clock" />{{ $readTime }} мин чтения</span>
            <time class="rd-metrics__item" datetime="{{ $post['published_raw'] ?? '' }}"><x-rd.icon name="calendar" />{{ $date }}</time>
        </div>
    </div>
    @if (!empty($post['image_path']))
        <a class="rd-card__media" href="{{ $url }}" tabindex="-1" aria-hidden="true">
            <img src="{{ $post['image_path'] }}" alt="" loading="lazy" width="542" height="250">
        </a>
    @endif
    <a class="rd-cta" href="{{ $url }}">Читать статью <x-rd.icon name="arrow-right" /></a>
</article>
