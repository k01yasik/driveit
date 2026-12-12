<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Привязка записи к машине автора.
 *
 * В макете подпись карточки бортжурнала — «Бортжурнал · BMW»: это марка машины,
 * о которой запись. Гараж пользователя уже есть в таблице cars, поэтому
 * добавляем необязательную ссылку на неё. У статей (не бортжурналов) car_id
 * остаётся пустым, и карточка показывает уточняющий раздел, как раньше.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->foreignId('car_id')->nullable()->after('user_id')
                ->constrained('cars')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('car_id');
        });
    }
};
