<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Статус бортжурнала автомобиля: active / pending / hidden / archived.
 * Существующие автомобили считаются активными.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->string('journal_status', 20)->default('active')->after('album_id');
            $table->unsignedBigInteger('journal_moderated_by')->nullable()->after('journal_status');
            $table->timestamp('journal_moderated_at')->nullable()->after('journal_moderated_by');
            $table->text('journal_reason')->nullable()->after('journal_moderated_at');
            $table->index('journal_status');
            $table->foreign('journal_moderated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->dropForeign(['journal_moderated_by']);
            $table->dropIndex(['journal_status']);
            $table->dropColumn(['journal_status', 'journal_moderated_by', 'journal_moderated_at', 'journal_reason']);
        });
    }
};
