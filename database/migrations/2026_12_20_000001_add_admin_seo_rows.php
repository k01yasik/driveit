<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Строки SEO-справочника для разделов админ-панели DriveIt.
 * Нужны, чтобы SeoService::getSeoData() не падал 404 при открытии новых разделов
 * (admin.verified/unverified/banned, бортжурналы, маршруты, жалобы, статистика, настройки).
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $rows = [
            'admin.verified' => ['Активные пользователи', 'Активные пользователи'],
            'admin.unverified' => ['Пользователи без подтверждения почты', 'Пользователи без подтверждения почты'],
            'admin.banned' => ['Заблокированные пользователи', 'Заблокированные пользователи'],
            'admin.seo' => ['SEO', 'Управление SEO'],
            'admin.journals' => ['Бортжурналы', 'Бортжурналы автомобилей'],
            'admin.routes' => ['Маршруты', 'Маршруты для автопутешествий'],
            'admin.reports' => ['Жалобы', 'Модерация жалоб'],
            'admin.statistics' => ['Статистика', 'Статистика сообщества'],
            'admin.settings' => ['Настройки', 'Настройки админ-панели'],
            'admin.settings.publications' => ['Настройки публикаций', 'Настройки публикаций'],
            'admin.settings.moderation' => ['Настройки модерации', 'Настройки модерации'],
            'admin.settings.notifications' => ['Настройки уведомлений', 'Настройки уведомлений'],
            'admin.settings.security' => ['Настройки безопасности', 'Настройки безопасности'],
            'admin.settings.integrations' => ['Настройки интеграций', 'Настройки интеграций'],
        ];

        $existing = DB::table('seo')->whereIn('route_name', array_keys($rows))->pluck('route_name')->all();

        $insert = [];
        foreach ($rows as $route => [$title, $description]) {
            if (!in_array($route, $existing, true)) {
                $insert[] = [
                    'route_name' => $route,
                    'title' => $title,
                    'description' => $description,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($insert !== []) {
            DB::table('seo')->insert($insert);
        }
    }

    public function down(): void
    {
        DB::table('seo')->whereIn('route_name', [
            'admin.verified', 'admin.unverified', 'admin.banned', 'admin.seo', 'admin.journals',
            'admin.routes', 'admin.reports', 'admin.statistics', 'admin.settings',
            'admin.settings.publications', 'admin.settings.moderation', 'admin.settings.notifications',
            'admin.settings.security', 'admin.settings.integrations',
        ])->delete();
    }
};
