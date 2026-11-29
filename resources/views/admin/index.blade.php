@extends('layouts.admin')

@section('admin-title', __('Dashboard'))

@section('content')
    <div class="admin-chart-grid">
        @php($analyticsCharts = ['usersChart' => 'datesQuery', 'countryChart' => 'countryQueryLabels', 'cityChart' => 'cityQueryLabels'])
        @foreach ([
            'postChart' => __('Number of articles published by month and year'),
            'commentsChart' => __('Total number of comments for all time'),
            'usersChart' => __('Users, sessions and events this month'),
            'countryChart' => __('Users by country this month'),
            'cityChart' => __('Users in Russia by city this month'),
        ] as $chartId => $label)
            <section class="admin-chart" aria-labelledby="{{ $chartId }}-label">
                <h2 id="{{ $chartId }}-label">{{ $label }}</h2>
                @if (!isset($analyticsCharts[$chartId]) || !empty($analytics[$analyticsCharts[$chartId]]))
                    <canvas id="{{ $chartId }}" role="img" aria-labelledby="{{ $chartId }}-label"></canvas>
                @elseif (array_key_exists($analyticsCharts[$chartId], $analytics))
                    <p>{{ __('No analytics data for this period') }}</p>
                @else
                    <p>{{ __('Google Analytics data is unavailable') }}</p>
                @endif
            </section>
        @endforeach
    </div>
@endsection

@push('admin-scripts')
    <x-googleanalytics :posts="$posts" :commentsVerified="$commentsVerified" :commentsNotVerified="$commentsNotVerified" :analytics="$analytics" />
@endpush
