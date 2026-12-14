<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            // Морфный индекс идёт по типу получателя первым, а шапка и страница
            // уведомлений выбирают по id получателя: «непрочитанные сначала свежие».
            $table->index(
                ['notifiable_id', 'notifiable_type', 'read_at', 'created_at'],
                'notifications_recipient_read_created_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
