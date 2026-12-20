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

    /**
     * Откат намеренно пустой: исходная миграция создания news удалена вместе с разделом,
     * а восстановление таблицы с внешним ключом на users ломало migrate:rollback
     * (RefreshDatabase на MySQL) — таблица news оставалась и блокировала удаление users.
     */
    public function down(): void
    {
        //
    }
};
