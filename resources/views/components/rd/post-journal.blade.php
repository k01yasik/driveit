@props(['post' => [], 'type' => null, 'readTime' => null])
@php
    $url = route('posts.show', ['slug' => $post['slug']]);
    // имя автора из профиля («Михаил Орлов»), иначе логин
    $author = $post['rd_author'] ?? ($post['user']['username'] ?? '');
    $initials = $post['rd_author_initials'] ?? '';
    $avatar = $post['user']['profile']['avatar'] ?? null;
    $label = $post['rd_type_label'] ?? $type ?? ($post['categories'][0]['displayname'] ?? null);
    $date = $post['rd_date'] ?? ($post['date_published'] ?? '');
    $readTime ??= ($post['rd_reading'] ?? 0) > 0 ? $post['rd_reading'] : null;
@endphp
<article class="rd-card rd-card--journal">
    <header class="rd-card__head">
        <x-rd.ava :name="$author" :initials="$initials" :avatar="$avatar" />
        <span class="rd-card__author">
            <a href="{{ route('user.profile', ['username' => $post['user']['username'] ?? $author]) }}">{{ $author }}</a>
            @if ($label)
                <span class="rd-card__type">{{ $label }}@if (!empty($post['rd_type_note'] ?? $post['rd_category'])) · {{ $post['rd_type_note'] ?? $post['rd_category'] }}@endif</span>
            @endif
        </span>
        <time class="rd-card__date" datetime="{{ $post['published_raw'] ?? '' }}">{{ $date }}</time>
        <span class="rd-card__menu" aria-hidden="true"><x-rd.icon name="dots" /></span>
    </header>

    <h3 class="rd-card__title"><a href="{{ $url }}">{{ $post['name'] }}</a></h3>

    <div class="rd-card__body">
        <a class="rd-card__media" href="{{ $url }}" tabindex="-1" aria-hidden="true">
            @if (!empty($post['image_path']))
                <img src="{{ $post['image_path'] }}" alt="{{ $post['name'] }}" loading="lazy" width="840" height="296">
            @endif
        </a>
        <div class="rd-card__text">
            <p class="rd-card__excerpt">{{ \Illuminate\Support\Str::limit(strip_tags((string) ($post['caption'] ?? '')), 220) }}</p>
            <div class="rd-metrics">
                <span class="rd-metrics__item"><x-rd.icon name="eye" />{{ $post['views'] ?? 0 }}</span>
                <span class="rd-metrics__item"><x-rd.icon name="heart" />{{ $post['rd_likes'] ?? 0 }}</span>
                <span class="rd-metrics__item"><x-rd.icon name="comment" />{{ $post['rd_comments'] ?? 0 }}</span>
            </div>
            {{-- кнопка живёт в правой колонке карточки, как в макете --}}
            <footer class="rd-card__foot">
                <a class="rd-cta" href="{{ $url }}">Читать далее <x-rd.icon name="arrow-right" /></a>
            </footer>
        </div>
    </div>
</article>
