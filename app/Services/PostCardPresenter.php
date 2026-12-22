<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;

/**
 * Готовит данные карточек записей для rd-дизайна: тип записи, уточняющая
 * категория, вариант карточки, автор, дата, счётчики. Используется главной
 * и страницей поиска, чтобы карточки выглядели одинаково.
 */
class PostCardPresenter
{
    public function __construct(private CategoryService $categoryService) {}

    /**
     * Плоская карта категорий: id => [parent_id, name, displayname].
     * Нужна, чтобы по категориям записи найти её верхнеуровневый тип
     * (Бортжурналы / Маршруты / Статьи) без лишних запросов.
     */
    public function categoryMap(?Collection $categories = null): array
    {
        $categories ??= $this->categoryService->getCategoriesForPostForm();
        $map = [];

        foreach ($categories as $category) {
            $map[$category->id] = [
                'parent_id' => $category->parentId,
                'name' => $category->name,
                'displayname' => $category->displayName,
            ];
        }

        return $map;
    }

    /**
     * Верхнеуровневый тип записи: поднимаемся по цепочке parent_id до корня.
     */
    public function topLevelType(array $categoryNames, array $categoryMap): ?array
    {
        $attached = [];

        foreach ($categoryMap as $category) {
            if (in_array($category['name'], $categoryNames, true)) {
                $attached[] = $category;
            }
        }

        if ($attached === []) {
            return null;
        }

        // тип записи — присоединённая категория верхнего уровня (Бортжурналы/Маршруты/Статьи)
        foreach ($attached as $category) {
            if ($category['parent_id'] === null) {
                return $category;
            }
        }

        // иначе (например, запись только в старой категории) поднимаемся до корня
        $cursor = $attached[0];

        for ($depth = 0; $cursor['parent_id'] !== null && $depth < 5; $depth++) {
            if (!isset($categoryMap[$cursor['parent_id']])) {
                break;
            }

            $cursor = $categoryMap[$cursor['parent_id']];
        }

        return $cursor;
    }

    /**
     * Готовит данные карточки: тип записи, уточняющая категория и вариант карточки.
     * «Статьи» рисуются как статьи, «Бортжурналы» и «Маршруты» — как бортжурналы.
     */
    public function present(array $post, array $categoryMap): array
    {
        $names = array_column($post['categories'] ?? [], 'name');
        $type = $this->topLevelType($names, $categoryMap);

        $post['rd_type'] = $type['displayname'] ?? ($post['categories'][0]['displayname'] ?? null);
        $post['rd_type_slug'] = $type['name'] ?? null;
        $post['rd_variant'] = ($type['name'] ?? null) === 'articles' ? 'article' : 'journal';
        $post['rd_category'] = $this->specificCategory($post['categories'] ?? [], $type);

        // данные карточки по макету: имя автора, абсолютная дата, счётчики
        $author = $this->authorName($post);
        $post['rd_author'] = $author;
        $post['rd_author_initials'] = $this->initials($author);
        $post['rd_date'] = $this->absoluteDate($post['published_raw'] ?? null);
        $post['rd_likes'] = (int) ($post['rating_count'] ?? 0);
        $post['rd_comments'] = (int) ($post['comments_count'] ?? 0);
        $post['rd_reading'] = (int) ($post['reading_time'] ?? 0);

        // в карточках макет подписывает тип в единственном числе: «Бортжурнал», «Статья»
        $post['rd_type_label'] = match ($type['name'] ?? null) {
            'journal' => 'Бортжурнал',
            'articles' => 'Статья',
            'routes' => 'Маршрут',
            default => $type['displayname'] ?? null,
        };

        // вторая часть подписи: марка машины у бортжурнала («Бортжурнал · BMW»),
        // иначе уточняющий раздел
        $post['rd_type_note'] = $post['car']['make'] ?? $post['rd_category'];

        // характеристики маршрута для карточек и страницы записи
        $route = $post['route_data'] ?? null;
        if (is_array($route)) {
            $post['rd_route_cities'] = $this->routeCities($route);
            $post['rd_route_length'] = ! empty($route['distance_km'])
                ? number_format((int) $route['distance_km'], 0, ',', ' ') . ' км'
                : null;
            $post['rd_route_duration'] = $this->routeDuration($route['duration_minutes'] ?? null);
            $post['rd_route_region'] = $route['region'] ?? null;
            $post['rd_route_road_type'] = \App\PostRoute::ROAD_TYPES[$route['road_type'] ?? ''] ?? null;
        }

        return $post;
    }

    /**
     * @param array<string, mixed> $route
     */
    private function routeCities(array $route): ?string
    {
        $start = trim((string) ($route['start_location'] ?? ''));
        $end = trim((string) ($route['end_location'] ?? ''));

        if ($start !== '' && $end !== '') {
            return $start . ' — ' . $end;
        }

        return $start !== '' ? $start : ($end !== '' ? $end : null);
    }

    private function routeDuration(mixed $minutes): ?string
    {
        if (! is_numeric($minutes) || (int) $minutes <= 0) {
            return null;
        }

        $minutes = (int) $minutes;
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        if ($hours === 0) {
            return $rest . ' мин';
        }

        return $rest > 0 ? $hours . ' ч ' . $rest . ' мин' : $hours . ' ч';
    }

    /**
     * Имя автора для карточки: подпись из профиля, иначе логин.
     */
    public function authorName(array $post): ?string
    {
        $profile = $post['user']['profile'] ?? [];
        $name = trim(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? ''));

        if ($name !== '') {
            return $name;
        }

        return $post['user']['username'] ?? null;
    }

    /**
     * Инициалы для аватара-заглушки: «Михаил Орлов» → «МО».
     */
    public function initials(?string $name): string
    {
        if ($name === null || $name === '') {
            return '';
        }

        $words = preg_split('/\s+/u', trim($name)) ?: [];
        $letters = '';

        foreach ($words as $word) {
            $letters .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return mb_substr($letters !== '' ? $letters : mb_strtoupper($name), 0, 2);
    }

    /**
     * Абсолютная дата публикации по-русски: «28 ноября 2026».
     */
    public function absoluteDate(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->locale('ru')->translatedFormat('j F Y');
    }

    /**
     * Уточняющая (дочерняя) категория записи — для подписи «Бортжурнал • Ремонт автомобиля».
     */
    public function specificCategory(array $categories, ?array $type): ?string
    {
        foreach ($categories as $category) {
            if ($type === null || $category['name'] !== $type['name']) {
                return $category['displayname'];
            }
        }

        return null;
    }
}
