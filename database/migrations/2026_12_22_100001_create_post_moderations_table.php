<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * История модерации публикаций: кто и когда отправил на проверку,
 * одобрил, отклонил или вернул на доработку.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_moderations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('moderator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 30);
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->index(['post_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_moderations');
    }
};
