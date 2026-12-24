@extends('layouts.admin')

@section('admin-title', 'Статистика')

@section('admin-actions')
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.statistics.export', array_filter(['period' => $period['days'], 'from' => $period['is_custom'] ?? false ? $period['from'] : null, 'to' => $period['is_custom'] ?? false ? $period['to'] : null])) }}">
        <x-admin.icon name="download" :size="20"/>
        <span>Скачать отчёт</span>
    </a>
@endsection

@section('admin-toolbar')
    <form method="GET" action="{{ route('admin.statistics') }}" class="admin-period-form">
        <div class="admin-select admin-select--lead admin-period-select">
            <span class="admin-select__lead" aria-hidden="true">
                <x-admin.icon name="calendar" :size="20"/>
            </span>
            <select name="period" aria-label="Период отчёта" onchange="this.form.submit()">
                @foreach ($periods as $days => $label)
                    <option value="{{ $days }}" @selected(!($period['is_custom'] ?? false) && $period['days'] === $days)>
                        {{ $period['days'] === $days && !($period['is_custom'] ?? false) ? $periodLabel : $label }}
                    </option>
                @endforeach
            </select>
            <x-admin.icon name="chevron-down" :size="18"/>
        </div>
        <input class="admin-input" type="date" name="from" value="{{ $period['from'] ?? '' }}" aria-label="С даты">
        <input class="admin-input" type="date" name="to" value="{{ $period['to'] ?? '' }}" aria-label="По дату">
        <button type="submit" class="admin-btn admin-btn--primary">Применить</button>
    </form>
@endsection

@section('content')
    @php
        $circumference = 2 * M_PI * 54;
        $gap = 2.0;
        $offset = 0.0;
        $donutSegments = [];
        foreach ($trafficSources as $source) {
            $full = $circumference * $source['percent'] / 100;
            $dash = max(0.0, $full - $gap);
            $donutSegments[] = [
                'label' => $source['label'],
                'percent' => $source['percent'],
                'color' => $source['color'],
                'dash' => number_format($dash, 2, '.', ''),
                'gap' => number_format($circumference - $dash, 2, '.', ''),
                'offset' => number_format(-$offset, 2, '.', ''),
            ];
            $offset += $full;
        }
    @endphp

    <div class="admin-stats">
        <section class="admin-kpi-grid" aria-label="Показатели за период">
            @foreach ($kpi as $item)
                <article class="admin-kpi">
                    <div class="admin-kpi__main">
                        <div class="admin-kpi__label">{{ $item['label'] }}</div>
                        <div class="admin-kpi__value-row">
                            <span class="admin-kpi__value">{{ $item['value'] }}</span>
                            @php
                                $delta = (string) ($item['delta'] ?? '');
                                $deltaTone = (str_starts_with($delta, '−') || str_starts_with($delta, '-'))
                                    ? ' admin-kpi__delta--down'
                                    : (str_starts_with($delta, '+') ? '' : ' admin-kpi__delta--flat');
                            @endphp
                            <span class="admin-kpi__delta{{ $deltaTone }}">{{ $item['delta'] }}</span>
                        </div>
                    </div>
                    <span class="admin-kpi__icon admin-kpi__icon--{{ $item['tone'] }}" aria-hidden="true">
                        <x-admin.icon :name="$item['icon']" :size="24"/>
                    </span>
                </article>
            @endforeach
        </section>

        <div class="admin-grid admin-grid--wide-narrow">
            <section class="admin-panel admin-attendance" aria-labelledby="stats-attendance-heading">
                <div class="admin-panel__head">
                    <h2 class="admin-panel__title" id="stats-attendance-heading">Посещаемость</h2>
                    @if (! empty($attendance['current']) || ! empty($attendance['previous']))
                    <div class="admin-chart-legend">
                        <span class="admin-chart-legend__item">
                            <span class="admin-chart-legend__dot admin-chart-legend__dot--current" aria-hidden="true"></span>
                            {{ $period['days'] <= 7 ? 'Эта неделя' : 'Текущий период' }}
                        </span>
                        <span class="admin-chart-legend__item">
                            <span class="admin-chart-legend__dot" aria-hidden="true"></span>
                            {{ $period['days'] <= 7 ? 'Прошлая' : 'Предыдущий период' }}
                        </span>
                    </div>
                    @endif
                </div>
                @include('admin.overview.partials.attendance-chart', ['attendance' => $attendance])
            </section>

            <section class="admin-panel admin-traffic" aria-labelledby="traffic-heading">
                <div class="admin-panel__head">
                    <h2 class="admin-panel__title" id="traffic-heading">Источники трафика</h2>
                </div>

                <div class="admin-traffic__body">
                    @if ($trafficSources === [])
                        <p class="admin-empty-cell">Нет данных Google Analytics</p>
                    @else
                    <svg class="admin-donut" viewBox="0 0 140 140" role="img"
                         aria-labelledby="traffic-chart-title traffic-chart-desc">
                        <title id="traffic-chart-title">Источники трафика</title>
                        <desc id="traffic-chart-desc">{{ $trafficSummary }}</desc>
                        <circle cx="70" cy="70" r="54" fill="none" stroke="#EEF0F6" stroke-width="20"/>
                        @foreach ($donutSegments as $segment)
                            <circle class="admin-donut__segment" cx="70" cy="70" r="54" fill="none"
                                    stroke="{{ $segment['color'] }}" stroke-width="20"
                                    stroke-dasharray="{{ $segment['dash'] }} {{ $segment['gap'] }}"
                                    stroke-dashoffset="{{ $segment['offset'] }}" transform="rotate(-90 70 70)"/>
                        @endforeach
                        <text class="admin-donut__center" x="70" y="70" text-anchor="middle" dominant-baseline="central">100%</text>
                    </svg>

                    <ul class="admin-traffic__legend" aria-label="Доли источников трафика">
                        @foreach ($trafficSources as $source)
                            <li class="admin-traffic__legend-item">
                                <span class="admin-traffic__dot" style="background: {{ $source['color'] }}" aria-hidden="true"></span>
                                <span class="admin-traffic__label">{{ $source['label'] }}</span>
                                <span class="admin-traffic__percent">{{ $source['percent'] }}%</span>
                            </li>
                        @endforeach
                    </ul>
                    @endif
                </div>
                <p class="admin-sr">Источники трафика: {{ $trafficSummary }}.</p>
            </section>
        </div>

        <div class="admin-grid admin-grid--wide-narrow">
            <section class="admin-panel" aria-labelledby="popular-posts-heading">
                <div class="admin-panel__head">
                    <h2 class="admin-panel__title" id="popular-posts-heading">Популярные публикации</h2>
                    <a class="admin-panel__link" href="{{ route('admin.posts') }}">
                        Все публикации
                        <x-admin.icon name="chevron-right" :size="16"/>
                    </a>
                </div>

                <ul class="admin-popular-list">
                    @forelse ($popularPosts as $post)
                        <li class="admin-popular-row">
                            <img class="admin-post-row__thumb" src="{{ $post['image'] }}"
                                 width="127" height="53" alt="" loading="lazy">
                            <div class="admin-post-row__main">
                                <a class="admin-post-row__title" href="{{ $post['url'] }}">{{ $post['title'] }}</a>
                                <span class="admin-post-row__author">{{ $post['type'] }}</span>
                            </div>
                            <div class="admin-popular-row__metrics">
                                <span class="admin-stat-metric">
                                    <x-admin.icon name="eye" :size="18"/>
                                    <span class="admin-sr">Просмотры:</span>
                                    <span>{{ $post['views'] }}</span>
                                </span>
                                <span class="admin-stat-metric">
                                    <x-admin.icon name="heart" :size="18"/>
                                    <span class="admin-sr">Нравится:</span>
                                    <span>{{ $post['likes'] }}</span>
                                </span>
                                <span class="admin-stat-metric">
                                    <x-admin.icon name="message-square" :size="18"/>
                                    <span class="admin-sr">Комментарии:</span>
                                    <span>{{ $post['comments'] }}</span>
                                </span>
                            </div>
                        </li>
                    @empty
                        <li class="admin-popular-row"><span class="admin-empty-cell">Публикаций пока нет</span></li>
                    @endforelse
                </ul>
            </section>

            <section class="admin-panel admin-devices" aria-labelledby="devices-heading">
                <div class="admin-panel__head">
                    <h2 class="admin-panel__title" id="devices-heading">Устройства</h2>
                </div>

                <ul class="admin-device-list">
                    @forelse ($devices as $device)
                        <li class="admin-device-row">
                            <div class="admin-device-row__head">
                                <span class="admin-device-row__icon" aria-hidden="true">
                                    <x-admin.icon :name="$device['icon']" :size="22"/>
                                </span>
                                <span class="admin-device-row__label">{{ $device['label'] }}</span>
                                <span class="admin-device-row__percent">{{ $device['percent'] }}%</span>
                            </div>
                            <div class="admin-device-row__track" role="progressbar" aria-valuemin="0" aria-valuemax="100"
                                 aria-valuenow="{{ $device['percent'] }}" aria-label="{{ $device['label'] }}: {{ $device['percent'] }}%">
                                <span class="admin-device-row__fill admin-device-row__fill--{{ $device['tone'] }}"
                                      style="width: {{ $device['percent'] }}%"></span>
                            </div>
                        </li>
                    @empty
                        <li class="admin-device-row"><span class="admin-empty-cell">Нет данных Google Analytics</span></li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endsection
