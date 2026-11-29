<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $lastId = 0;

        do {
            $duplicates = DB::table('favorites')->select('image_id', 'user_id')
                ->selectRaw('MIN(id) AS first_id')
                ->groupBy('image_id', 'user_id')
                ->havingRaw('COUNT(*) > 1 AND MIN(id) > ?', [$lastId])
                ->orderBy('first_id')
                ->limit(500)
                ->get();

            foreach ($duplicates as $favorite) {
                DB::table('favorites')->where('image_id', $favorite->image_id)
                    ->where('user_id', $favorite->user_id)->where('id', '>', $favorite->first_id)->delete();
                $lastId = $favorite->first_id;
            }
        } while ($duplicates->isNotEmpty());

        Schema::table('favorites', function (Blueprint $table) {
            $table->unique(['image_id', 'user_id'], 'favorites_image_user_unique');
        });
    }

    public function down(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)
            && !collect(Schema::getIndexes('favorites'))->contains(
                fn (array $index) => $index['name'] !== 'favorites_image_user_unique'
                    && ($index['columns'][0] ?? null) === 'image_id'
            )) {
            Schema::table('favorites', fn (Blueprint $table) => $table->index('image_id'));
        }

        Schema::table('favorites', fn (Blueprint $table) => $table->dropUnique('favorites_image_user_unique'));
    }
};
