<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Следы ошибок ответа. Laravel намеренно не пишет их в лог: HttpException и
 * AuthorizationException исключены из отчётов, а 404 в этом проекте вообще приходит
 * ответом (Route::fallback → PageController::notFound), поэтому разбор инцидента вроде
 * «по ссылке из письма 403» упирался в пустые логи.
 *
 * Клиентские ошибки уходят в отдельный канал http (шум от ботов не мешает основному
 * логу), серверные — в основной. Причину берём у исключения, которое обработчик
 * прикрепил к ответу (Illuminate\Routing\Pipeline::handleException → withException).
 */
class LogHttpErrors
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $status = $response->getStatusCode();

        // 422 показывает сама форма, дублировать нечего
        if ($status < 400 || $status === 422) {
            return $response;
        }

        // причина лежит в публичном свойстве: Illuminate\Http\Response::$exception
        // (Illuminate\Routing\Pipeline::handleException → withException)
        $exception = property_exists($response, 'exception') ? $response->exception : null;

        $context = array_filter([
            'status' => $status,
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'user_id' => $request->user()?->getKey(),
            'ip' => $request->ip(),
            'referer' => $request->headers->get('referer'),
            'exception' => $exception instanceof Throwable ? $exception::class : null,
            'message' => $exception instanceof Throwable ? mb_substr($exception->getMessage(), 0, 200) : null,
        ], static fn ($value): bool => $value !== null && $value !== '');

        if ($status >= 500) {
            Log::error('HTTP ' . $status, $context);
        } else {
            Log::channel('http')->info('HTTP ' . $status, $context);
        }

        return $response;
    }
}
