<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Шаблон Title/Description для типа страниц.
 *
 * @property int $id
 * @property string $type
 * @property string $title_template
 * @property string|null $description_template
 */
class SeoTemplate extends Model
{
    protected $fillable = ['type', 'title_template', 'description_template'];

    /**
     * Описание типов шаблонов: подпись, переменные, пример для предпросмотра.
     *
     * @return array<string, array{label:string,placeholders:list<string>,sample:array<string,string>}>
     */
    public static function types(): array
    {
        return [
            'post' => [
                'label' => 'Публикации',
                'placeholders' => ['post_title', 'post_name', 'post_description', 'category_name', 'site_name'],
                'sample' => [
                    'post_title' => 'Замена масла своими руками — DriveIt',
                    'post_name' => 'Замена масла своими руками',
                    'post_description' => 'Пошаговая инструкция по замене масла в двигателе.',
                    'category_name' => 'Ремонт',
                    'site_name' => 'DriveIt',
                ],
            ],
            'journal' => [
                'label' => 'Бортжурналы',
                'placeholders' => ['post_title', 'post_name', 'post_description', 'category_name', 'car_name', 'site_name'],
                'sample' => [
                    'post_title' => 'Замена масла — бортжурнал BMW 330i',
                    'post_name' => 'Замена масла',
                    'post_description' => 'Как прошла замена масла в BMW 330i.',
                    'category_name' => 'Бортжурналы',
                    'car_name' => 'BMW 330i',
                    'site_name' => 'DriveIt',
                ],
            ],
            'route' => [
                'label' => 'Маршруты',
                'placeholders' => ['post_title', 'post_name', 'post_description', 'category_name', 'region', 'site_name'],
                'sample' => [
                    'post_title' => 'По Карелии на машине — маршрут',
                    'post_name' => 'По Карелии на машине',
                    'post_description' => 'Маршрут Петрозаводск — Мурманск на 1250 км.',
                    'category_name' => 'Маршруты',
                    'region' => 'Карелия',
                    'site_name' => 'DriveIt',
                ],
            ],
            'category' => [
                'label' => 'Категории',
                'placeholders' => ['category_display', 'category_slug', 'page', 'page_suffix', 'page_sentence', 'site_name'],
                'sample' => [
                    'category_display' => 'Ремонт',
                    'category_slug' => 'repair',
                    'page' => '1',
                    'page_suffix' => '',
                    'page_sentence' => '',
                    'site_name' => 'DriveIt',
                ],
            ],
            'profile' => [
                'label' => 'Профили пользователей',
                'placeholders' => ['username', 'base_title', 'base_description', 'site_name'],
                'sample' => [
                    'username' => 'm.orlov',
                    'base_title' => 'Профиль участника — DriveIt',
                    'base_description' => 'Публикации и активность участника.',
                    'site_name' => 'DriveIt',
                ],
            ],
            'pagination' => [
                'label' => 'Страницы пагинации',
                'placeholders' => ['base_title', 'base_description', 'page', 'page_suffix', 'page_sentence', 'site_name'],
                'sample' => [
                    'base_title' => 'Публикации — DriveIt',
                    'base_description' => 'Все публикации сообщества.',
                    'page' => '2',
                    'page_suffix' => ' — страница 2',
                    'page_sentence' => ' Страница 2.',
                    'site_name' => 'DriveIt',
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{label:string,placeholders:list<string>,sample:array<string,string>}>
     */
    public static function defaults(): array
    {
        return self::types();
    }

    /**
     * Шаблоны по умолчанию (title/description) для типа.
     *
     * @return array{title:string,description:string}
     */
    public static function defaultTemplates(string $type): array
    {
        return match ($type) {
            'category' => [
                'title' => '{category_display}{page_suffix}',
                'description' => 'Все записи раздела «{category_display}» на {site_name}.{page_sentence}',
            ],
            'profile' => ['title' => '{base_title} {username}', 'description' => '{base_description} {username}'],
            'pagination' => ['title' => '{base_title}', 'description' => '{base_description}'],
            default => ['title' => '{post_title}', 'description' => '{post_description}'],
        };
    }
}
