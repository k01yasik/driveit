<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Строки справочника SEO для страниц калькуляторов: SeoRepository ищет запись
 * по имени маршрута через firstOrFail, поэтому без них новые URL отдают 404.
 * Вставка идемпотентна: существующие route_name не трогаем.
 */
return new class extends Migration
{
    /** @var array<string, array{title: string, description: string}> */
    private array $rows = [
        'calculators.index' => [
            'title' => 'Автомобильные калькуляторы — DriveIt',
            'description' => 'Онлайн-калькуляторы для автомобилистов: расчёт растаможки и утильсбора при ввозе автомобиля, пошлины, акциза, НДС и сбора за таможенные операции.',
        ],
        'calculators.customs' => [
            'title' => 'Калькулятор растаможки авто 2026 — пошлина, утильсбор, НДС и сбор',
            'description' => 'Рассчитайте таможенные платежи при ввозе автомобиля: пошлину, акциз, НДС, сбор за таможенные операции и утильсбор. Личное пользование и коммерческий ввоз, ДВС и электромобили.',
        ],
        'calculators.utilization' => [
            'title' => 'Калькулятор утильсбора 2026 на легковые автомобили',
            'description' => 'Расчёт утилизационного сбора для легковых автомобилей категории M1: коэффициенты ПП № 1291 в редакции ПП № 1713, льготные ставки для личного пользования, электромобили и ДВС.',
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('seo')) {
            return;
        }

        $now = now();

        foreach ($this->rows as $routeName => $row) {
            if (DB::table('seo')->where('route_name', $routeName)->exists()) {
                continue;
            }

            DB::table('seo')->insert([
                'route_name' => $routeName,
                'title' => $row['title'],
                'description' => $row['description'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('seo')) {
            return;
        }

        DB::table('seo')->whereIn('route_name', array_keys($this->rows))->delete();
    }
};
