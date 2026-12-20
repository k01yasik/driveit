@props(['from' => 1, 'to' => 0, 'total' => 0, 'current' => 1, 'last' => 1, 'urlPattern' => null, 'urls' => []])

@if ($total > 0)
    @php
        $pageUrl = function (int $page) use ($urlPattern, $urls) {
            if (isset($urls[$page])) {
                return $urls[$page];
            }
            if ($urlPattern) {
                return str_replace('{page}', (string) $page, $urlPattern);
            }
            return request()->url() . '?' . http_build_query(array_merge(request()->query(), ['page' => $page]));
        };

        $items = [];
        if ($last <= 1) {
            $items = [];
        } elseif ($last <= 7) {
            $items = range(1, $last);
        } else {
            $items[] = 1;
            if ($current <= 2) {
                $items = [1, 2, 3, '...', $last];
            } elseif ($current >= $last - 2) {
                $items = [1, '...', $last - 2, $last - 1, $last];
            } else {
                $items[] = '...';
                $items[] = $current - 1;
                $items[] = $current;
                $items[] = $current + 1;
                $items[] = '...';
                $items[] = $last;
            }
            $items = array_values(array_unique($items, SORT_REGULAR));
        }
    @endphp

    <nav class="admin-pagination" aria-label="Постраничная навигация">
        <span class="admin-pagination__info">{{ $from }}–{{ $to }} из {{ number_format($total, 0, '', ' ') }}</span>

        @if ($last > 1)
            <div class="admin-pagination__list">
                @if ($current > 1)
                    <a class="admin-pagination__link admin-pagination__link--nav" href="{{ $pageUrl($current - 1) }}" rel="prev" aria-label="Предыдущая страница">
                        <x-admin.icon name="chevron-left" :size="18"/>
                    </a>
                @else
                    <span class="admin-pagination__link admin-pagination__link--nav is-disabled" aria-hidden="true"><x-admin.icon name="chevron-left" :size="18"/></span>
                @endif

                @foreach ($items as $item)
                    @if ($item === '...')
                        <span class="admin-pagination__dots">…</span>
                    @elseif ($item === $current)
                        <span class="admin-pagination__link is-active" aria-current="page">{{ $item }}</span>
                    @else
                        <a class="admin-pagination__link" href="{{ $pageUrl((int) $item) }}">{{ $item }}</a>
                    @endif
                @endforeach

                @if ($current < $last)
                    <a class="admin-pagination__link admin-pagination__link--nav" href="{{ $pageUrl($current + 1) }}" rel="next" aria-label="Следующая страница">
                        <x-admin.icon name="chevron-right" :size="18"/>
                    </a>
                @else
                    <span class="admin-pagination__link admin-pagination__link--nav is-disabled" aria-hidden="true"><x-admin.icon name="chevron-right" :size="18"/></span>
                @endif
            </div>
        @endif
    </nav>
@endif