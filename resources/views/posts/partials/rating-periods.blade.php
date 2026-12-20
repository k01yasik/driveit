<nav class="rd-best-periods" aria-label="{{ __('Rating period') }}" @isset($ratingPeriod) data-rating-leaderboard @endisset>
    <a class="rd-best-periods__item {{ isset($ratingPeriod) ? '' : 'is-active' }}"
        href="{{ route('posts.rated') }}"
        @unless (isset($ratingPeriod)) aria-current="page" @endunless>{{ __('All time') }}</a>
    <a class="rd-best-periods__item {{ ($ratingPeriod ?? null) === 'week' ? 'is-active' : '' }}"
        href="{{ route('posts.rated.period', 'week') }}"
        @if (($ratingPeriod ?? null) === 'week') aria-current="page" @endif>{{ __('Last 7 days') }}</a>
    <a class="rd-best-periods__item {{ ($ratingPeriod ?? null) === 'month' ? 'is-active' : '' }}"
        href="{{ route('posts.rated.period', 'month') }}"
        @if (($ratingPeriod ?? null) === 'month') aria-current="page" @endif>{{ __('Last 30 days') }}</a>
</nav>
