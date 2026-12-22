<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_views_daily', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->date('view_date');
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
            $table->unique(['post_id', 'view_date']);
            $table->index('view_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_views_daily');
    }
};
