<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;

/**
 * Режим обслуживания из настроек: посетители видят 503, администраторы
 * и страницы входа/админки работают как обычно.
 */
class EnsureSiteNotInMaintenance
{
    public function handle(Request $request, Closure $next)
    {
        $settings = app(SettingsService::class);

        if (! $settings->get('general.maintenance')) {
            return $next($request);
        }

        $user = $request->user();
        if ($user !== null && method_exists($user, 'hasRole') && $user->hasRole('admin')) {
            return $next($request);
        }

        if ($request->is('admin', 'admin/*', 'login', 'login/*', 'logout')) {
            return $next($request);
        }

        return response()->view('errors.maintenance', [
            'siteName' => (string) $settings->get('general.site_name'),
        ], 503);
    }
}
