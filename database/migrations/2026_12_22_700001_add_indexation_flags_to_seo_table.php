<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seo', function (Blueprint $table) {
            if (! Schema::hasColumn('seo', 'is_indexable')) {
                $table->boolean('is_indexable')->default(true)->after('description');
            }
            if (! Schema::hasColumn('seo', 'is_followable')) {
                $table->boolean('is_followable')->default(true)->after('is_indexable');
            }
        });
    }

    public function down(): void
    {
        Schema::table('seo', function (Blueprint $table) {
            foreach (['is_indexable', 'is_followable'] as $column) {
                if (Schema::hasColumn('seo', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
