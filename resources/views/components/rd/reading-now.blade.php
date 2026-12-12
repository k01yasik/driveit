@props(['posts' => []])
@if (!empty($posts))
    <section class="rd-panel">
        <div class="rd-reading">
            <h2 class="rd-reading__title">🔥 Читают сейчас</h2>
            @foreach (array_slice($posts, 0, 2) as $teaser)
                <a class="rd-reading__item" href="{{ route('posts.show', ['slug' => $teaser['slug']]) }}">
                    <span class="rd-reading__thumb">
                        @if (!empty($teaser['image_path']))
                            <img src="{{ $teaser['image_path'] }}" alt="{{ $teaser['name'] }}" loading="lazy" width="76" height="63">
                        @endif
                    </span>
                    <span class="rd-reading__text">
                        @if (!empty($teaser['category']))
                            <span class="rd-reading__cat">{{ $teaser['category'] }}</span>
                        @endif
                        <span class="rd-reading__name">{{ $teaser['name'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
        <img class="rd-reading__decor" src="/images/rd/shapes/firs.png" alt="" aria-hidden="true">
    </section>
@endif
