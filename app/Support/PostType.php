<?php

declare(strict_types=1);

namespace App\Support;

use App\Category;
use App\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Тип записи по корневой категории: Бортжурнал / Маршрут / Статья.
 */
final class PostType
{
    public const LABELS = [
        'journal' => 'Бортжурнал',
        'routes' => 'Маршрут',
        'articles' => 'Статья',
    ];

    public static function label(Post $post, Collection $categoryMap): string
    {
        if ($post->car_id !== null) {
            return 'Бортжурнал';
        }

        foreach ($post->categories as $category) {
            $root = $categoryMap->get($category->id);
            $guard = 0;

            while ($root && $root->parent_id !== null && $guard++ < 10) {
                $parent = $categoryMap->get($root->parent_id);
                if (! $parent instanceof Category) {
                    break;
                }
                $root = $parent;
            }

            $label = match ($root?->name) {
                'journal' => 'Бортжурнал',
                'routes' => 'Маршрут',
                'articles' => 'Статья',
                default => null,
            };

            if ($label !== null) {
                return $label;
            }
        }

        return 'Статья';
    }

    /**
     * @return array<int, Category>
     */
    public static function categoryMap(): array
    {
        return Category::query()->get(['id', 'name', 'parent_id'])->keyBy('id')->all();
    }

    /**
     * id корневой категории и всех её потомков.
     *
     * @return list<int>
     */
    public static function categoryIds(string $rootName): array
    {
        $root = Category::query()->where('name', $rootName)->first();
        if ($root === null) {
            return [];
        }

        $ids = [$root->id];
        $frontier = [$root->id];
        $guard = 0;

        while ($frontier !== [] && $guard++ < 10) {
            $children = Category::query()->whereIn('parent_id', $frontier)->pluck('id')->all();
            $children = array_values(array_diff($children, $ids));
            if ($children === []) {
                break;
            }
            $ids = array_merge($ids, $children);
            $frontier = $children;
        }

        return array_map('intval', $ids);
    }

    /**
     * Фильтр публикаций по типу записи (journal / routes / articles).
     */
    public static function applyFilter(Builder $query, string $type): void
    {
        $journalIds = self::categoryIds('journal');
        $routeIds = self::categoryIds('routes');

        match ($type) {
            'journal' => $query->where(function (Builder $where) use ($journalIds): void {
                $where->whereNotNull('car_id')
                    ->orWhereHas('categories', fn (Builder $categories) => $categories->whereIn('categories.id', $journalIds));
            }),
            'routes' => $query->whereNull('car_id')
                ->whereHas('categories', fn (Builder $categories) => $categories->whereIn('categories.id', $routeIds)),
            'articles' => $query->whereNull('car_id')
                ->whereDoesntHave('categories', fn (Builder $categories) => $categories->whereIn('categories.id', array_merge($journalIds, $routeIds))),
            default => null,
        };
    }
}
