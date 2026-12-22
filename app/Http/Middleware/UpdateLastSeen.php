<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Отмечает фактическое последнее посещение сайта. Пишем не чаще раза в 5 минут
 * и только в last_seen_at, чтобы не сдвигать updated_at записи пользователя.
 */
class UpdateLastSeen
{
    private const TOUCH_INTERVAL_MINUTES = 5;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null) {
            $lastSeen = $user->last_seen_at;

            if ($lastSeen === null || $lastSeen->lt(now()->subMinutes(self::TOUCH_INTERVAL_MINUTES))) {
                $now = now();
                DB::table('users')->where('id', $user->id)->update(['last_seen_at' => $now]);
                $user->last_seen_at = $now;
            }
        }

        return $next($request);
    }
}
