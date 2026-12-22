<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Статусы комментариев: pending / published / hidden / spam.
 * is_verified остаётся синхронизированным для публичных выборок сайта.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->after('is_verified');
            $table->unsignedBigInteger('moderated_by')->nullable()->after('status');
            $table->timestamp('moderated_at')->nullable()->after('moderated_by');
            $table->text('moderation_reason')->nullable()->after('moderated_at');
            $table->index('status');
            $table->foreign('moderated_by')->references('id')->on('users')->nullOnDelete();
        });

        DB::table('comments')->where('is_verified', true)->update(['status' => 'published']);
        DB::table('comments')->where('is_verified', false)->update(['status' => 'pending']);
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropForeign(['moderated_by']);
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'moderated_by', 'moderated_at', 'moderation_reason']);
        });
    }
};
