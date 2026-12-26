<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Строки справочника SEO для калькуляторов автокредита и лизинга.
 * Вставка идемпотентна: существующие route_name не трогаем.
 */
return new class extends Migration
{
    /** @var array<string, array{title: string, description: string}> */
    private array $rows = [
        'calculators.credit' => [
            'title' => 'Калькулятор автокредита 2026 — расчёт платежа и переплаты онлайн',
            'description' => 'Рассчитайте ежемесячный платёж по автокредиту: стоимость автомобиля, первоначальный взнос, срок, ставка и тип платежей — аннуитет или дифференцированные.',
        ],
        'calculators.leasing' => [
            'title' => 'Калькулятор лизинга автомобиля 2026 — расчёт платежей онлайн',
            'description' => 'Рассчитайте лизинговый платёж по ставке финансирования: аванс, срок договора и выкупная стоимость — платёж, сумма выплат и удорожание за срок.',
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
