<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SEO-строка для экрана «Редактировать HTML» (admin.posts.html): без неё
 * SeoService::getSeoData() бросает ModelNotFoundException и экран отдаёт 404.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('seo')->updateOrInsert(
            ['route_name' => 'admin.posts.html'],
            [
                'title' => 'Редактировать HTML',
                'description' => 'Редактирование HTML-текста публикации',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );
    }

    public function down(): void
    {
        DB::table('seo')->where('route_name', 'admin.posts.html')->delete();
    }
};
