<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Строка справочника SEO для калькулятора дисков.
 * Вставка идемпотентна: существующую строку route_name не трогаем.
 */
return new class extends Migration
{
    private string $routeName = 'calculators.disks';

    private string $title = 'Калькулятор дисков — вылет ET, разболтовка и ширина шин онлайн';

    private string $description = 'Сравните штатный и новый диск: смещение колеса наружу и внутрь, изменение колеи, проверка разболтовки PCD и центрального отверстия DIA, рекомендуемая ширина шин.';

    public function up(): void
    {
        if (! Schema::hasTable('seo')) {
            return;
        }

        if (DB::table('seo')->where('route_name', $this->routeName)->exists()) {
            return;
        }

        $now = now();

        DB::table('seo')->insert([
            'route_name' => $this->routeName,
            'title' => $this->title,
            'description' => $this->description,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('seo')) {
            return;
        }

        DB::table('seo')->where('route_name', $this->routeName)->delete();
    }
};
