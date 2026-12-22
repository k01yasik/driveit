<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Характеристики маршрутов: точки старта/финиша, длина, время в пути,
 * регион, тип дороги и координаты. Одна запись на публикацию.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('start_location', 255)->nullable();
            $table->string('end_location', 255)->nullable();
            $table->unsignedInteger('distance_km')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->string('region', 100)->nullable();
            $table->string('road_type', 30)->nullable();
            $table->text('coordinates')->nullable();
            $table->timestamps();
            $table->index('region');
            $table->index('road_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_routes');
    }
};
