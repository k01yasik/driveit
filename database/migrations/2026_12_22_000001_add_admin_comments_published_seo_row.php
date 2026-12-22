<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SEO-строка для новой вкладки «Опубликовано» в разделе комментариев:
 * SeoService::getSeoData() ищет запись по имени маршрута и падает 404 без неё.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('seo')->updateOrInsert(
            ['route_name' => 'admin.comments.published'],
            [
                'title' => 'Опубликованные комментарии',
                'description' => 'Опубликованные комментарии',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );
    }

    public function down(): void
    {
        DB::table('seo')->where('route_name', 'admin.comments.published')->delete();
    }
};
