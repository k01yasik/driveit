<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Период отчёта для разделов «Обзор» и «Статистика»: скользящее окно
 * (последние N дней включая сегодня) и такой же период перед ним для сравнения.
 */
final class AnalyticsPeriod
{
    /** @var list<int> */
    public const DAYS = [7, 14, 30, 90];

    private const MONTHS = [
        1 => 'янв', 2 => 'фев', 3 => 'мар', 4 => 'апр', 5 => 'мая', 6 => 'июн',
        7 => 'июл', 8 => 'авг', 9 => 'сен', 10 => 'окт', 11 => 'ноя', 12 => 'дек',
    ];

    /**
     * @return array{days:int,start:Carbon,end:Carbon,previousStart:Carbon,previousEnd:Carbon}
     */
    public static function resolve(mixed $value, ?Carbon $now = null, mixed $from = null, mixed $to = null): array
    {
        $today = ($now ?? now())->copy();

        if (is_string($from) && is_string($to) && $from !== '' && $to !== '') {
            try {
                $start = Carbon::createFromFormat('Y-m-d', $from)->startOfDay();
                $end = Carbon::createFromFormat('Y-m-d', $to)->endOfDay();
                if ($start->lte($end) && $end->gte($start) && $start->diffInDays($end) <= 366) {
                    $days = max(1, (int) $start->diffInDays($end) + 1);
                    $previousEnd = $start->copy()->subSecond();
                    $previousStart = $previousEnd->copy()->subDays($days - 1)->startOfDay();

                    return [
                        'days' => $days,
                        'start' => $start,
                        'end' => $end,
                        'previousStart' => $previousStart,
                        'previousEnd' => $previousEnd,
                        'is_custom' => true,
                        'from' => $start->toDateString(),
                        'to' => $end->toDateString(),
                    ];
                }
            } catch (\Throwable) {
                // Некорректные даты — откатываемся к скользящему периоду.
            }
        }

        $days = (int) $value;
        if (! in_array($days, self::DAYS, true)) {
            $days = 7;
        }

        $end = $today->copy()->endOfDay();
        $start = $today->copy()->subDays($days - 1)->startOfDay();
        $previousEnd = $start->copy()->subSecond();
        $previousStart = $previousEnd->copy()->subDays($days - 1)->startOfDay();

        return [
            'days' => $days,
            'start' => $start,
            'end' => $end,
            'previousStart' => $previousStart,
            'previousEnd' => $previousEnd,
            'is_custom' => false,
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
        ];
    }

    /**
     * @return array<int, string> варианты для селектора периода
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::DAYS as $days) {
            $options[$days] = 'За ' . $days . ' дней';
        }

        return $options;
    }

    public static function label(Carbon $start, Carbon $end): string
    {
        $startMonth = self::MONTHS[$start->month] ?? '';
        $endMonth = self::MONTHS[$end->month] ?? '';

        if ($start->year !== $end->year) {
            return sprintf('%d %s %d – %d %s %d', $start->day, $startMonth, $start->year, $end->day, $endMonth, $end->year);
        }

        if ($start->month !== $end->month) {
            return sprintf('%d %s – %d %s %d', $start->day, $startMonth, $end->day, $endMonth, $end->year);
        }

        return sprintf('%d–%d %s %d', $start->day, $end->day, $endMonth, $end->year);
    }

    public static function delta(int|float|null $current, int|float|null $previous): string
    {
        if ($current === null || $previous === null || $previous <= 0) {
            return '—';
        }

        $percent = (int) round(($current - $previous) / $previous * 100);
        if ($percent === 0) {
            return '0%';
        }

        return ($percent > 0 ? '+' : '−') . abs($percent) . '%';
    }

    public static function number(int|float|null $value): string
    {
        if ($value === null) {
            return '—';
        }

        return number_format((int) round((float) $value), 0, ',', ' ');
    }

    public static function duration(int|float|null $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }

        $seconds = (int) round((float) $seconds);
        $minutes = intdiv($seconds, 60);
        $rest = $seconds % 60;

        if ($minutes >= 60) {
            return intdiv($minutes, 60) . ' ч ' . ($minutes % 60) . ' мин';
        }

        return $minutes . ' мин ' . $rest . ' с';
    }
}
