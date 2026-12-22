<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Модерация публикаций: статус проверки, время отправки, модератор и причина.
 * Существующие записи считаются одобренными, чтобы не скрыть контент сайта.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('moderation_status', 20)->default('approved')->after('is_published');
            $table->timestamp('submitted_at')->nullable()->after('moderation_status');
            $table->unsignedBigInteger('moderated_by')->nullable()->after('submitted_at');
            $table->timestamp('moderated_at')->nullable()->after('moderated_by');
            $table->text('moderation_reason')->nullable()->after('moderated_at');
            $table->index('moderation_status');
            $table->foreign('moderated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropForeign(['moderated_by']);
            $table->dropIndex(['moderation_status']);
            $table->dropColumn(['moderation_status', 'submitted_at', 'moderated_by', 'moderated_at', 'moderation_reason']);
        });
    }
};
