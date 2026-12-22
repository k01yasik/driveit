<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('navigation_items', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->string('url');
            $table->string('icon', 50)->default('home');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        Schema::create('social_links', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('url');
            $table->string('icon', 50)->default('telegram');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        $now = now();
        $nav = [
            ['label' => 'Главная', 'url' => '/', 'icon' => 'home', 'sort_order' => 1],
            ['label' => 'Бортжурналы', 'url' => '/category/journal', 'icon' => 'car', 'sort_order' => 2],
            ['label' => 'Маршруты', 'url' => '/category/routes', 'icon' => 'pin', 'sort_order' => 3],
            ['label' => 'Посты', 'url' => '/posts', 'icon' => 'posts', 'sort_order' => 4],
        ];
        foreach ($nav as $item) {
            DB::table('navigation_items')->insert($item + ['is_visible' => true, 'created_at' => $now, 'updated_at' => $now]);
        }

        $social = [
            ['name' => 'Telegram', 'url' => 'https://t.me/driveitwithme', 'icon' => 'telegram', 'sort_order' => 1],
            ['name' => 'ВКонтакте', 'url' => 'https://vk.com/driveitwithme', 'icon' => 'vk', 'sort_order' => 2],
            ['name' => 'YouTube', 'url' => 'https://www.youtube.com/@driveitwithme', 'icon' => 'youtube', 'sort_order' => 3],
        ];
        foreach ($social as $item) {
            DB::table('social_links')->insert($item + ['is_visible' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('social_links');
        Schema::dropIfExists('navigation_items');
    }
};
