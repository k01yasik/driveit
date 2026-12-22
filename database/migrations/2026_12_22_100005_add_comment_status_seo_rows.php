<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SEO-строки для новых вкладок комментариев «Скрытые» и «Спам».
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach ([
            'admin.comments.hidden' => ['Скрытые комментарии', 'Скрытые комментарии'],
            'admin.comments.spam' => ['Комментарии-спам', 'Комментарии-спам'],
        ] as $route => [$title, $description]) {
            DB::table('seo')->updateOrInsert(
                ['route_name' => $route],
                ['title' => $title, 'description' => $description, 'created_at' => $now, 'updated_at' => $now],
            );
        }
    }

    public function down(): void
    {
        DB::table('seo')->whereIn('route_name', ['admin.comments.hidden', 'admin.comments.spam'])->delete();
    }
};
