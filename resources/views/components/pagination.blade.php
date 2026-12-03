@if ($paginator->hasPages())
    @php
        $parameters = $routeParameters ?? [];
        $query = request()->query();
        unset($query['page']);
        $paginator->appends(isset($pageRoute) ? [] : $query);
        $pageUrl = isset($pageRoute)
            ? fn (int $number) => route(
                $number === 1 ? $firstRoute : $pageRoute,
                ($number === 1 ? [] : ['id' => $number]) + $parameters + $query,
            )
            : $paginator->url(...);
        $window = \Illuminate\Pagination\UrlWindow::make($paginator->onEachSide(2));
    @endphp

    <nav class="pagination-wrapper flex flex-h-center-all" aria-label="{{ __('Pagination') }}">
        <ul class="pagination">
            @if ($paginator->onFirstPage())
                <li class="page-item disabled" aria-disabled="true"><span class="page-link" aria-hidden="true">&lsaquo;</span></li>
            @else
                <li class="page-item">
                    <a class="page-link" href="{{ $pageUrl($paginator->currentPage() - 1) }}" rel="prev" aria-label="@lang('pagination.previous')">&lsaquo;</a>
                </li>
            @endif

            @foreach (array_filter($window) as $pages)
                @if (!$loop->first)
                    <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                @endif
                @foreach ($pages as $number => $url)
                    @if ($number === $paginator->currentPage())
                        <li class="page-item active" aria-current="page"><span class="page-link">{{ $number }}</span></li>
                    @else
                        <li class="page-item"><a class="page-link" href="{{ isset($pageRoute) ? $pageUrl($number) : $url }}">{{ $number }}</a></li>
                    @endif
                @endforeach
            @endforeach

            @if ($paginator->hasMorePages())
                <li class="page-item">
                    <a class="page-link" href="{{ $pageUrl($paginator->currentPage() + 1) }}" rel="next" aria-label="@lang('pagination.next')">&rsaquo;</a>
                </li>
            @else
                <li class="page-item disabled" aria-disabled="true"><span class="page-link" aria-hidden="true">&rsaquo;</span></li>
            @endif
        </ul>
    </nav>
@endif
