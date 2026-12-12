@props(['posts' => []])
@if (!empty($posts))
    <section class="rd-panel">
        <h2 class="rd-panel__head"><x-rd.icon name="fire" />Читают сейчас</h2>
        <div class="rd-reading">
            @foreach ($posts as $teaser)
                <a class="rd-reading__item" href="{{ route('posts.show', ['slug' => $teaser['slug']]) }}">
                    <span class="rd-reading__thumb">
                        @if (!empty($teaser['image_path']))
                            <img src="{{ $teaser['image_path'] }}" alt="{{ $teaser['name'] }}" loading="lazy" width="120" height="120">
                        @endif
                    </span>
                    <span>
                        @if (!empty($teaser['category']))
                            <span class="rd-reading__cat">{{ $teaser['category'] }}</span>
                        @endif
                        <span class="rd-reading__title">{{ $teaser['name'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
        <svg class="rd-reading__decor" viewBox="0 0 280 30" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 30V14l40-10 34 14 44-12 38 16 42-14 36 10 46-8v20z" fill="currentColor" />
        </svg>
    </section>
@endif
