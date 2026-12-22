<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Общие правила для таблиц админки: параметры фильтров в URL, ссылки сортировки,
 * пагинация с сохранением фильтров и пресеты периода.
 */
final class AdminQuery
{
    /**
     * Оставляет только непустые строковые параметры из белого списка.
     *
     * @param list<string> $keys
     * @return array<string, string>
     */
    public static function only(Request $request, array $keys): array
    {
        $result = [];

        foreach ($keys as $key) {
            $value = $request->query($key);
            if (is_string($value)) {
                $value = trim($value);
            }
            if (is_scalar($value) && (string) $value !== '') {
                $result[$key] = (string) $value;
            }
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function url(string $baseUrl, array $params): string
    {
        $params = array_filter(
            $params,
            static fn ($value): bool => $value !== null && $value !== ''
        );

        if ($params === []) {
            return $baseUrl;
        }

        return $baseUrl . (str_contains($baseUrl, '?') ? '&' : '?') . http_build_query($params);
    }

    /**
     * Ссылка сортировки: сохраняет фильтры, меняет sort и сбрасывает страницу.
     *
     * @param array<string, mixed> $params
     */
    public static function sortUrl(string $baseUrl, array $params, string $sort): string
    {
        unset($params['page']);
        $params['sort'] = $sort;

        return self::url($baseUrl, $params);
    }

    /**
     * Шаблон пагинации через query-параметр page с сохранением фильтров.
     *
     * @param array<string, mixed> $params
     */
    public static function pagePattern(string $baseUrl, array $params): string
    {
        unset($params['page']);
        $url = self::url($baseUrl, $params);

        return $url . (str_contains($url, '?') ? '&' : '?') . 'page={page}';
    }

    /**
     * Пресет периода (сегодня / 7 / 30 / 90 дней) для колонки даты.
     */
    public static function applyPeriod(Builder $query, string $column, string $period): void
    {
        $days = match ($period) {
            'today' => 0,
            '7' => 7,
            '30' => 30,
            '90' => 90,
            default => null,
        };

        if ($days === null) {
            return;
        }

        $start = $days === 0 ? now()->startOfDay() : now()->subDays($days - 1)->startOfDay();
        $query->where($column, '>=', $start)->where($column, '<=', now());
    }

    /**
     * @return array<string, string>
     */
    public static function periodOptions(): array
    {
        return [
            '' => 'За всё время',
            'today' => 'Сегодня',
            '7' => 'За 7 дней',
            '30' => 'За 30 дней',
            '90' => 'За 90 дней',
        ];
    }

    public static function normalizePeriod(?string $value): string
    {
        return in_array($value, ['today', '7', '30', '90'], true) ? (string) $value : '';
    }
}
