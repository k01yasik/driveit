<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Поля страницы профиля по макету: обложка, интересы, любимый автомобиль,
 * контакты, а также характеристики автомобиля и признак «основной».
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('cover')->nullable()->after('avatar');
            $table->text('interests')->nullable()->after('about');
            $table->string('favorite_car', 100)->nullable()->after('interests');
            $table->string('vk_url', 255)->nullable()->after('favorite_car');
            $table->string('telegram_url', 255)->nullable()->after('vk_url');
            $table->string('youtube_url', 255)->nullable()->after('telegram_url');
        });

        Schema::table('cars', function (Blueprint $table) {
            $table->string('body', 50)->nullable()->after('year');
            $table->decimal('engine_volume', 3, 1)->nullable()->after('body');
            $table->unsignedSmallInteger('power_hp')->nullable()->after('engine_volume');
            $table->boolean('is_primary')->default(false)->after('power_hp');
        });
    }

    public function down(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->dropColumn(['body', 'engine_volume', 'power_hp', 'is_primary']);
        });

        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn(['cover', 'interests', 'favorite_car', 'vk_url', 'telegram_url', 'youtube_url']);
        });
    }
};
