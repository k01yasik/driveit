<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Redirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Редиректы из админки (SEO → Редиректы): работает до маршрутизации,
 * поэтому ловит и старые адреса, у которых больше нет маршрута.
 * Список активных редиректов кэшируется и сбрасывается моделью Redirect.
 */
class RedirectLegacyUrls
{
    public function handle(Request $request, Closure $next)
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = '/' . ltrim($request->path(), '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        if ($path === '/admin' || str_starts_with($path, '/admin/')) {
            return $next($request);
        }

        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('redirects')) {
                return $next($request);
            }

            $map = Cache::remember(Redirect::CACHE_KEY, 300, static function (): array {
                return Redirect::query()
                    ->where('is_active', true)
                    ->get(['from_path', 'to_path', 'status_code'])
                    ->mapWithKeys(static fn (Redirect $redirect): array => [
                        $redirect->from_path => ['to' => $redirect->to_path, 'status' => (int) $redirect->status_code],
                    ])
                    ->all();
            });
        } catch (\Throwable) {
            return $next($request);
        }

        if (! isset($map[$path])) {
            return $next($request);
        }

        DB::table('redirects')->where('from_path', $path)->increment('hits');

        return redirect()->to($map[$path]['to'], $map[$path]['status']);
    }
}
