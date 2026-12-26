<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Пункт меню «Калькуляторы» для страницы /calculators.
 * Вставка идемпотентна: если пункт с такой ссылкой уже есть (в том числе добавленный
 * вручную в админке), ничего не меняем.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('navigation_items')) {
            return;
        }

        $exists = DB::table('navigation_items')
            ->where('url', '/calculators')
            ->orWhere('url', '/calculators/')
            ->exists();

        if ($exists) {
            return;
        }

        $now = now();

        DB::table('navigation_items')->insert([
            'label' => 'Калькуляторы',
            'url' => '/calculators',
            'icon' => 'calculator',
            'sort_order' => 5,
            'is_visible' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('navigation_items')) {
            return;
        }

        DB::table('navigation_items')->where('url', '/calculators')->where('icon', 'calculator')->delete();
    }
};
