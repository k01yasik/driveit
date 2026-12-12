<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Счётчики для карточек главной страницы по макету.
 *
 * likes_count    — лайки (♥). До появления реальной функциональности лайков
 *                  значение заполняется вручную/сидером; карточки главной
 *                  показывают именно его.
 * comments_total — счётчик комментариев для карточек главной. Отдельная колонка,
 *                  потому что реальное количество приходит из withCount('comments')
 *                  (алиас comments_count) — колонка с таким именем конфликтовала бы.
 *                  Когда комментарии на сайте будут считаться как в макете,
 *                  карточки переключаются на реальный comments_count.
 * reading_time   — время чтения в минутах; null означает «посчитать по тексту».
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->unsignedInteger('likes_count')->default(0)->after('views');
            $table->unsignedInteger('comments_total')->default(0)->after('likes_count');
            $table->unsignedSmallInteger('reading_time')->nullable()->after('comments_total');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropColumn(['likes_count', 'comments_total', 'reading_time']);
        });
    }
};
