<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Шаблоны метатегов по умолчанию: повторяют текущие заголовки и описания,
 * администратор может переопределить их на вкладке «Шаблоны».
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach ([
            'post' => ['{post_title}', '{post_description}'],
            'journal' => ['{post_title}', '{post_description}'],
            'route' => ['{post_title}', '{post_description}'],
            'category' => ['{category_display}{page_suffix}', 'Все записи раздела «{category_display}» на {site_name}.{page_sentence}'],
            'profile' => ['{base_title} {username}', '{base_description} {username}'],
            'pagination' => ['{base_title}', '{base_description}'],
        ] as $type => [$title, $description]) {
            DB::table('seo_templates')->updateOrInsert(
                ['type' => $type],
                ['title_template' => $title, 'description_template' => $description, 'created_at' => $now, 'updated_at' => $now],
            );
        }
    }

    public function down(): void
    {
        DB::table('seo_templates')->whereIn('type', ['post', 'journal', 'route', 'category', 'profile', 'pagination'])->delete();
    }
};
