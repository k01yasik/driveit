<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Строка справочника SEO для шинного калькулятора.
 * Вставка идемпотентна: существующую строку route_name не трогаем.
 */
return new class extends Migration
{
    private string $routeName = 'calculators.tires';

    private string $title = 'Калькулятор шин — сравнение размеров и диаметра колеса онлайн';

    private string $description = 'Сравните два размера шин: внешний диаметр, клиренс, показания спидометра, ширина колеса и рекомендуемая ширина диска — по маркировке вида 205/55 R16.';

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
