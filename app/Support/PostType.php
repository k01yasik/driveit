<?php

declare(strict_types=1);

namespace App\Support;

use App\Category;
use App\Post;
use Illuminate\Support\Collection;

/**
 * Тип записи по корневой категории: Бортжурнал / Маршрут / Статья.
 */
final class PostType
{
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
}
