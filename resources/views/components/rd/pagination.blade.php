@props(['paginator' => null, 'pageRoute' => 'page.paginate', 'firstRoute' => 'page.home', 'paginatorUrls' => false, 'routeParameters' => []])
@php
    $current = $paginator?->currentPage() ?? 1;
    $last = $paginator?->lastPage() ?? 1;
    // paginatorUrls — ссылки берём у самого пагинатора (query-параметр page=),
    // иначе — маршруты с номером страницы в пути (главная и её разделы).
    // Текущие query-параметры (например ?source=feed) переносим в ссылки страниц.
    $query = collect(request()->query())->except('page')->all();
    $url = fn (int $number): string => $paginatorUrls
        ? $paginator->url($number)
        : route(
            $number === 1 ? $firstRoute : $pageRoute,
            ($number === 1 ? [] : ['id' => $number]) + $routeParameters + $query,
        );
@endphp
@if ($paginator && $paginator->hasPages())
    <nav class="rd-pagination" aria-label="Постраничная навигация">
        @if ($current > 1)
            <a class="rd-pagination__item rd-pagination__item--prev" href="{{ $url($current - 1) }}" rel="prev">
                <x-rd.icon name="arrow-right" /> Назад
            </a>
        @endif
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
