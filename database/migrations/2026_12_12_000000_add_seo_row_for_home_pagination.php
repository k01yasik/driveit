<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Главная страница получила постраничную навигацию по адресу /page/{id}
 * (route name page.paginate). SeoService читает запись по имени маршрута
 * через firstOrFail(), поэтому без строки в seo такой URL отдаёт 404.
 * Заголовок и описание берём у главной: постраничные страницы в проекте
 * используют SEO родительского маршрута (как best.rated.paginate).
 */
return new class extends Migration
{
    public function up(): void
    {
        $home = DB::table('seo')->where('route_name', 'page.home')->first();

        if ($home === null || DB::table('seo')->where('route_name', 'page.paginate')->exists()) {
            return;
        }

        DB::table('seo')->insert([
            'route_name' => 'page.paginate',
            'title' => $home->title,
            'description' => $home->description,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('seo')->where('route_name', 'page.paginate')->delete();
    }
};
