<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Опечатка в заголовке страницы подтверждения почты («элекстронной»).
 * Сидеры на проде не запускаются, поэтому строку справочника мета правит миграция.
 */
return new class extends Migration
{
    private const TYPO = 'Подтверждение адреса элекстронной почты';
    private const FIXED = 'Подтверждение адреса электронной почты';

    public function up(): void
    {
        DB::table('seo')
            ->where('route_name', 'verification.notice')
            ->where('title', self::TYPO)
            ->update(['title' => self::FIXED, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('seo')
            ->where('route_name', 'verification.notice')
            ->where('title', self::FIXED)
            ->update(['title' => self::TYPO, 'updated_at' => now()]);
    }
};
