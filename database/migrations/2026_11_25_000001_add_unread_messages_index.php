<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->index(['friend_id', 'new', 'user_id'], 'messages_recipient_unread_index');
        });
    }

    public function down(): void
    {
        // InnoDB can replace the implicit foreign-key index with the composite index.
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)
            && !Schema::hasIndex('messages', 'messages_friend_id_foreign')) {
            Schema::table('messages', function (Blueprint $table): void {
                $table->index('friend_id', 'messages_friend_id_foreign');
            });
        }

        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('messages_recipient_unread_index');
        });
    }
};
