<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Строки справочника SEO для калькуляторов транспортного налога и ОСАГО.
 * Вставка идемпотентна: существующие route_name не трогаем.
 */
return new class extends Migration
{
    /** @var array<string, array{title: string, description: string}> */
    private array $rows = [
        'calculators.transport-tax' => [
            'title' => 'Калькулятор транспортного налога 2026 по регионам — расчёт онлайн',
            'description' => 'Рассчитайте транспортный налог на легковой автомобиль по ставке вашего региона: мощность, месяцы владения и повышающий коэффициент для дорогих автомобилей.',
        ],
        'calculators.osago' => [
            'title' => 'Калькулятор ОСАГО 2026 — расчёт стоимости полиса онлайн',
            'description' => 'Ориентировочная стоимость ОСАГО по тарифам Банка России 2026 года: территория, КБМ, возраст и стаж водителя, мощность двигателя и сезонное использование.',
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
