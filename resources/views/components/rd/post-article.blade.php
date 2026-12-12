@props(['post' => [], 'readTime' => null])
@php
    $url = route('posts.show', ['slug' => $post['slug']]);
    // плашки по макету: тип записи («Статья») + уточняющий раздел («Обслуживание»)
    $badges = collect([$post['rd_type_label'] ?? $post['rd_type'] ?? null, $post['rd_category'] ?? null])->filter()->unique()->values();
    $readTime ??= ($post['rd_reading'] ?? 0) > 0 ? $post['rd_reading'] : max(1, (int) ceil(count(preg_split('/\s+/u', trim(strip_tags((string) ($post['caption'] ?? '')))) ?: []) / 180));
    $date = $post['rd_date'] ?? ($post['date_published'] ?? '');
@endphp
<article class="rd-card rd-card--article">
    @if ($badges->isNotEmpty())
        <div class="rd-badges">
            @foreach ($badges as $badge)
                <span class="rd-badge {{ $loop->first ? 'rd-badge--orange' : '' }}">{{ $badge }}</span>
            @endforeach
        </div>
    @endif

    <div class="rd-card__body">
        <div class="rd-card__text">
            <h3 class="rd-card__title"><a href="{{ $url }}">{{ $post['name'] }}</a></h3>
            <p class="rd-card__excerpt">{{ \Illuminate\Support\Str::limit(strip_tags((string) ($post['caption'] ?? '')), 240) }}</p>
            <div class="rd-metrics rd-metrics--meta">
                <span class="rd-metrics__item"><x-rd.icon name="clock" />{{ $readTime }} мин чтения</span>
                <span class="rd-metrics__item"><x-rd.icon name="calendar" />{{ $date }}</span>
            </div>
        </div>
        <a class="rd-card__media" href="{{ $url }}" tabindex="-1" aria-hidden="true">
            @if (!empty($post['image_path']))
                <img src="{{ $post['image_path'] }}" alt="{{ $post['name'] }}" loading="lazy" width="542" height="250">
            @endif
        </a>
    </div>

    <footer class="rd-card__foot">
        <a class="rd-cta" href="{{ $url }}">Читать далее <x-rd.icon name="arrow-right" /></a>
    </footer>
</article>
