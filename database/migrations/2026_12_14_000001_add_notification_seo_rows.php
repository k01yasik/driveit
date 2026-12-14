<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Новые маршруты уведомлений должны иметь строку в справочнике мета: SeoRepository
 * резолвит мета через firstOrFail, и без строки страница отдаёт 404.
 * Сидеры на проде не запускаются, поэтому строки едут миграцией.
 */
return new class extends Migration
{
    /** @var array<string, array{title: string, description: string}> */
    private const ROWS = [
        'user.notifications' => [
            'title' => 'Уведомления пользователя',
            'description' => 'Список уведомлений пользователя',
        ],
        'user.notifications.show' => [
            'title' => 'Просмотр уведомления',
            'description' => 'Полный текст уведомления пользователя',
        ],
    ];

    public function up(): void
    {
        foreach (self::ROWS as $route => $row) {
            if (DB::table('seo')->where('route_name', $route)->exists()) {
                continue;
            }

            DB::table('seo')->insert([
                'route_name' => $route,
                'title' => $row['title'],
                'description' => $row['description'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('seo')->whereIn('route_name', array_keys(self::ROWS))->delete();
    }
};
