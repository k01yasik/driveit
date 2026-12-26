<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Строки справочника SEO для калькуляторов расхода топлива и стоимости владения.
 * Вставка идемпотентна: существующие route_name не трогаем.
 */
return new class extends Migration
{
    /** @var array<string, array{title: string, description: string}> */
    private array $rows = [
        'calculators.fuel' => [
            'title' => 'Калькулятор расхода топлива — стоимость поездки и л/100 км',
            'description' => 'Рассчитайте стоимость поездки по расходу топлива, цене за литр и расстоянию или фактический расход по заправке — литры, рубли и цена километра.',
        ],
        'calculators.ownership' => [
            'title' => 'Калькулятор стоимости владения авто — расходы за год и ₽/км',
            'description' => 'Стоимость владения автомобилем: топливо, страховка, ТО и ремонт, налог и амортизация — расходы за год, за весь срок и на километр пробега.',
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
