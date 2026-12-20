<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Раздел «Новости» удалён из проекта вместе с админским CRUD и публичной страницей,
 * поэтому таблица news больше не используется.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('news');
    }

    public function down(): void
    {
        Schema::create('news', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 191)->unique();
            $table->string('title', 255);
            $table->text('description');
            $table->string('name', 255);
            $table->text('caption');
            $table->text('body');
            $table->text('image_path');
            $table->boolean('is_published')->default(false);
            $table->dateTime('date_published')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('views')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }
};
