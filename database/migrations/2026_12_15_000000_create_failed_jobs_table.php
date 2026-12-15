<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Таблица для провалившихся задач очереди. Без неё failer (`config/queue.php` → `failed`)
 * не мог записать ни одной задачи: `queue:failed` падал с «table doesn't exist», а потеря
 * рассылки (сообщение, уведомление по Reverb) оставалась вообще без следа.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('failed_jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('failed_jobs');
    }
};
