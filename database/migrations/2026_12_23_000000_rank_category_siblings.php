<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $categories = DB::table('categories')->orderBy('sort_order')->orderBy('id')
                ->lockForUpdate()->get(['id', 'parent_id', 'sort_order']);

            foreach ($categories->groupBy('parent_id') as $siblings) {
                foreach ($siblings as $position => $category) {
                    if ((int) $category->sort_order !== $position) {
                        DB::table('categories')->where('id', $category->id)->update(['sort_order' => $position]);
                    }
                }
            }
        });
    }

    public function down(): void
    {
        // Original ordering weights cannot be reconstructed.
    }
};
