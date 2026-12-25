@php
    $labels = $attendance['labels'] ?? [];
    $current = array_values($attendance['current'] ?? []);
    $previous = array_values($attendance['previous'] ?? []);
@endphp

@if (empty($current) && empty($previous))
<div class="admin-chart admin-chart--empty">
    <p class="admin-empty-cell">Нет данных Google Analytics за выбранный период</p>
    <p class="admin-empty-cell admin-chart__hint">
        Проверьте подключение счётчика в <a href="{{ route('admin.settings.integrations') }}">настройках интеграций</a>.
    </p>
</div>
@else
@php
    $count = max(count($labels), count($current), count($previous), 1);
    $width = 640;
    $height = 196;
    $padLeft = 56;
    $padRight = 16;
    $padTop = 8;
    $padBottom = 28;
    $plotWidth = $width - $padLeft - $padRight;
    $plotHeight = $height - $padTop - $padBottom;

    $maxSeries = max(array_merge([0], $current, $previous));
    $stepSize = $maxSeries <= 100 ? 25 : ($maxSeries <= 1000 ? 100 : ($maxSeries <= 10000 ? 1000 : 5000));
    $maxY = max($stepSize * 2, (int) ceil($maxSeries / $stepSize) * $stepSize);
    $steps = (int) round($maxY / $stepSize);

    $pointX = static function (int $index) use ($count, $padLeft, $plotWidth): float {
        if ($count <= 1) {
            return $padLeft + $plotWidth / 2;
        }

        return $padLeft + ($index * $plotWidth / ($count - 1));
    };

    $pointY = static function (float $value) use ($maxY, $padTop, $plotHeight): float {
        $clamped = max(0, min($value, $maxY));

        return $padTop + $plotHeight * (1 - $clamped / $maxY);
    };

    $toPath = static function (array $values) use ($pointX, $pointY): string {
        $points = [];
        foreach (array_values($values) as $index => $value) {
            $points[] = sprintf('%.1f,%.1f', $pointX($index), $pointY((float) $value));
        }

        return $points === [] ? '' : 'M ' . implode(' L ', $points);
    };

    $currentPath = $toPath($current);
    $previousPath = $toPath($previous);

    $areaPath = '';
    if ($currentPath !== '') {
        $baseY = $padTop + $plotHeight;
        $lastIndex = max(count($current) - 1, 0);
        $areaPath = $currentPath
            . sprintf(' L %.1f,%.1f', $pointX($lastIndex), $baseY)
            . sprintf(' L %.1f,%.1f', $pointX(0), $baseY)
            . ' Z';
    }

    $formatValue = static fn (int|float $value): string => number_format((float) $value, 0, ',', ' ');

    $currentSummary = [];
    foreach ($current as $index => $value) {
        $currentSummary[] = ($labels[$index] ?? ($index + 1)) . ' — ' . $formatValue($value);
    }
    $previousSummary = [];
    foreach ($previous as $index => $value) {
        $previousSummary[] = ($labels[$index] ?? ($index + 1)) . ' — ' . $formatValue($value);
    }
    $summary = 'Посещаемость. Текущий период: ' . implode(', ', $currentSummary)
        . '. Предыдущий период: ' . implode(', ', $previousSummary) . '.';

    $gradientId = 'admin-attendance-gradient';
@endphp

<div class="admin-chart">
    <p class="admin-sr">{{ $summary }}</p>
    <svg class="admin-chart__svg" viewBox="0 0 {{ $width }} {{ $height }}" role="img"
         aria-labelledby="admin-attendance-title admin-attendance-desc" preserveAspectRatio="xMidYMid meet">
        <title id="admin-attendance-title">Посещаемость</title>
        <desc id="admin-attendance-desc">{{ $summary }}</desc>
        <defs>
            <linearGradient id="{{ $gradientId }}" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#9480E0" stop-opacity=".18"/>
                <stop offset="100%" stop-color="#9480E0" stop-opacity="0"/>
            </linearGradient>
        </defs>

        @for ($step = 0; $step <= $steps; $step++)
            @php
                $axisValue = $step * $stepSize;
                $axisY = $pointY((float) $axisValue);
            @endphp
            <line class="admin-chart__grid" x1="{{ $padLeft }}" y1="{{ sprintf('%.1f', $axisY) }}"
                  x2="{{ $width - $padRight }}" y2="{{ sprintf('%.1f', $axisY) }}"/>
            <text class="admin-chart__label" x="{{ $padLeft - 12 }}" y="{{ sprintf('%.1f', $axisY + 4) }}"
                  text-anchor="end">{{ number_format($axisValue, 0, ',', ' ') }}</text>
        @endfor

        @foreach ($labels as $index => $label)
            <text class="admin-chart__label" x="{{ sprintf('%.1f', $pointX((int) $index)) }}"
                  y="{{ $height - 8 }}" text-anchor="middle">{{ $label }}</text>
        @endforeach

        @if ($areaPath !== '')
            <path class="admin-chart__area" d="{{ $areaPath }}" fill="url(#{{ $gradientId }})"/>
        @endif

        @if ($previousPath !== '')
            <path class="admin-chart__line admin-chart__line--previous" d="{{ $previousPath }}" fill="none"
                  stroke="#A7ABBE" stroke-width="2" stroke-dasharray="6 6" stroke-linecap="round"
                  stroke-linejoin="round"/>
        @endif

        @if ($currentPath !== '')
            <path class="admin-chart__line admin-chart__line--current" d="{{ $currentPath }}" fill="none"
                  stroke="#9480E0" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            @foreach ($current as $index => $value)
                <circle class="admin-chart__point" cx="{{ sprintf('%.1f', $pointX((int) $index)) }}"
                        cy="{{ sprintf('%.1f', $pointY((float) $value)) }}" r="5" fill="#FFFFFF"
                        stroke="#9480E0" stroke-width="2.5"/>
            @endforeach
        @endif
    </svg>
</div>
@endif
