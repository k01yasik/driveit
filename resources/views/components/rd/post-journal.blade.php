@props(['post' => [], 'type' => null, 'readTime' => null])
@php
    $url = route('posts.show', ['slug' => $post['slug']]);
    $author = $post['user']['username'] ?? '';
    $avatar = $post['user']['profile']['avatar'] ?? null;
    $label = $type ?? ($post['categories'][0]['displayname'] ?? null);
    $words = count(preg_split('/\s+/u', trim(strip_tags((string) ($post['caption'] ?? '')))) ?: []);
    $readTime ??= max(1, (int) ceil($words / 180));
@endphp
<article class="rd-card rd-card--journal">
    <header class="rd-card__head">
        <x-rd.ava :name="$author" :avatar="$avatar" />
        <span class="rd-card__author">
            <a href="{{ route('user.profile', ['username' => $author]) }}">{{ $author }}</a>
            @if ($label)
                <span class="rd-card__type">{{ $label }}@isset($post['car']) • {{ $post['car'] }}@endisset</span>
            @endif
        </span>
        <time class="rd-card__date" datetime="{{ $post['published_at'] ?? '' }}">{{ $post['date_published'] ?? '' }}</time>
        <span class="rd-card__menu" aria-hidden="true"><x-rd.icon name="dots" /></span>
    </header>

    <h3 class="rd-card__title"><a href="{{ $url }}">{{ $post['name'] }}</a></h3>

    <div class="rd-card__body">
        <a class="rd-card__media" href="{{ $url }}" tabindex="-1" aria-hidden="true">
            @if (!empty($post['image_path']))
                <img src="{{ $post['image_path'] }}" alt="{{ $post['name'] }}" loading="lazy" width="500" height="375">
            @endif
        </a>
        <div class="rd-card__text">
            <p class="rd-card__excerpt">{{ \Illuminate\Support\Str::limit(strip_tags((string) ($post['caption'] ?? '')), 220) }}</p>
            <div class="rd-metrics">
                <span class="rd-metrics__item"><x-rd.icon name="eye" />{{ $post['views'] ?? 0 }}</span>
                @include('posts.partials.vote', ['post' => $post])
                <span class="rd-metrics__item"><x-rd.icon name="comment" />{{ $post['comments_count'] ?? 0 }}</span>
                <span class="rd-metrics__item"><x-rd.icon name="clock" />{{ $readTime }} мин чтения</span>
            </div>
        </div>
    </div>

    <footer class="rd-card__foot">
        <a class="rd-cta" href="{{ $url }}">Читать далее <x-rd.icon name="arrow-right" /></a>
    </footer>
</article>
