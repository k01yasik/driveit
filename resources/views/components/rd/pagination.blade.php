@props(['paginator' => null, 'pageRoute' => 'page.paginate', 'firstRoute' => 'page.home', 'paginatorUrls' => false])
@php
    $current = $paginator?->currentPage() ?? 1;
    $last = $paginator?->lastPage() ?? 1;
    // paginatorUrls — ссылки берём у самого пагинатора (query-параметр page=),
    // иначе — маршруты с номером страницы в пути (главная и её разделы).
    $url = fn (int $number): string => $paginatorUrls
        ? $paginator->url($number)
        : ($number === 1 ? route($firstRoute) : route($pageRoute, ['id' => $number]));
@endphp
@if ($paginator && $paginator->hasPages())
    <nav class="rd-pagination" aria-label="Постраничная навигация">
        @php $previous = null; @endphp
        @foreach (range(1, $last) as $number)
            @continue($number !== 1 && $number !== $last && abs($number - $current) > 1)
            @if ($previous !== null && $number - $previous > 1)
                <span class="rd-pagination__item rd-pagination__item--gap">&hellip;</span>
            @endif
            @if ($number === $current)
                <span class="rd-pagination__item is-current" aria-current="page">{{ $number }}</span>
            @else
                <a class="rd-pagination__item" href="{{ $url($number) }}">{{ $number }}</a>
            @endif
            @php $previous = $number; @endphp
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="rd-pagination__item rd-pagination__item--next" href="{{ $url($current + 1) }}" rel="next">
                Далее <x-rd.icon name="arrow-right" />
            </a>
        @else
            <span class="rd-pagination__item rd-pagination__item--next is-disabled">Далее <x-rd.icon name="arrow-right" /></span>
        @endif
    </nav>
@endif
