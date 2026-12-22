<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user === null || ! $user->hasRole('admin')) {
            abort(403, 'Доступно только администраторам.');
        }

        return $next($request);
    }
}
