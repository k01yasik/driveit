<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Строки справочника SEO для калькуляторов окупаемости ГБО и стоимости ТО.
 * Вставка идемпотентна: существующие route_name не трогаем.
 */
return new class extends Migration
{
    /** @var array<string, array{title: string, description: string}> */
    private array $rows = [
        'calculators.gbo' => [
            'title' => 'Калькулятор окупаемости ГБО — расчёт экономии на газе онлайн',
            'description' => 'Рассчитайте выгоду от установки ГБО: экономия на километр, срок окупаемости в месяцах и километрах, чистая экономия за срок владения автомобилем.',
        ],
        'calculators.service' => [
            'title' => 'Калькулятор стоимости ТО — плановые ТО и ремонт за год и ₽/км',
            'description' => 'Стоимость технического обслуживания автомобиля: плановые ТО по интервалу, внеплановый ремонт и расходники — расходы за год, за срок владения и на километр.',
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
