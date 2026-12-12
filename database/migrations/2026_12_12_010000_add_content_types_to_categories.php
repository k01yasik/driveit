<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Три типа записей на верхнем уровне: Бортжурналы, Маршруты, Статьи.
 * Прежние разделы (Авто, Мото, Право, Полезное со своими подкатегориями)
 * становятся подразделами «Статей» — их структура не меняется.
 * Подписи приводим к виду с заглавной буквы: в навигации сайта они и так
 * показывались с большой буквы, теперь это совпадает с данными.
 */
return new class extends Migration
{
    private const TYPES = [
        'journal' => 'Бортжурналы',
        'routes' => 'Маршруты',
        'articles' => 'Статьи',
    ];

    private const LEGACY_LABELS = [
        'auto' => 'Авто',
        'auto-reviews' => 'Обзоры автомобилей',
        'auto-repairs' => 'Ремонт автомобиля',
        'car-care' => 'Уход за автомобилем',
        'car-device' => 'Устройство автомобиля',
        'auto-tips-for-begining' => 'Советы начинающим',
        'moto' => 'Мото',
        'moto-reviews' => 'Обзоры мотоциклов',
        'moto-repairs' => 'Ремонт мотоцикла',
        'moto-care' => 'Уход за мотоциклом',
        'law' => 'Право',
        'helpful' => 'Полезное',
    ];

    public function up(): void
    {
        $now = now();

        foreach (self::TYPES as $name => $displayname) {
            DB::table('categories')->updateOrInsert(
                ['name' => $name],
                [
                    'displayname' => $displayname,
                    'has_child' => $name === 'articles',
                    'parent_id' => null,
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );
        }

        $articlesId = DB::table('categories')->where('name', 'articles')->value('id');

        if ($articlesId === null) {
            return;
        }

        foreach (self::LEGACY_LABELS as $name => $displayname) {
            DB::table('categories')->where('name', $name)->update([
                'displayname' => $displayname,
                'updated_at' => $now,
            ]);
        }

        DB::table('categories')
            ->whereIn('name', ['auto', 'moto', 'law', 'helpful'])
            ->whereNull('parent_id')
            ->update(['parent_id' => $articlesId, 'updated_at' => $now]);
    }

    public function down(): void
    {
        DB::table('categories')
            ->whereIn('name', ['auto', 'moto', 'law', 'helpful'])
            ->update(['parent_id' => null]);

        DB::table('categories')->whereIn('name', array_keys(self::TYPES))->delete();
    }
};
