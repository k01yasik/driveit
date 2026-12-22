<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use ReCaptcha\ReCaptcha;

class Captcha
{
    public function handle(Request $request, Closure $next, ?string $context = null)
    {
        $secret = config('recaptcha.private_key');
        $settings = app(\App\Services\SettingsService::class);
        $context = $context ?: 'registration';

        // reCAPTCHA не настроена (например, на staging): проверка не выполняется,
        // иначе формы регистрации были бы сломаны в окружении без ключей.
        if (!is_string($secret) || $secret === '') {
            return $next($request);
        }

        if ($context === 'registration' && ! $settings->get('integrations.recaptcha_registration', true)) {
            return $next($request);
        }

        if ($context === 'suspicious') {
            $enabled = $settings->get('security.captcha_suspicious', true)
                && $settings->get('integrations.recaptcha_suspicious', true);
            if (! $enabled || ! $request->session()->get('auth.suspicious', false)) {
                return $next($request);
            }
        }

        $token = $request->input('recaptcha_token');

        if (!is_string($token) || $token === '') {
            throw ValidationException::withMessages(['recaptcha' => 'Не удалось пройти проверку reCAPTCHA. Попробуйте ещё раз.']);
        }

        $response = (new ReCaptcha($secret))
            ->setExpectedHostname(parse_url(config('app.url'), PHP_URL_HOST))
            ->setExpectedAction($context === 'suspicious' ? 'login' : 'registration')
            ->setScoreThreshold(0.7)
            ->verify($token, $request->ip());

        if (!$response->isSuccess()) {
            throw ValidationException::withMessages(['recaptcha' => 'Не удалось пройти проверку reCAPTCHA. Попробуйте ещё раз.']);
        }

        return $next($request);
    }
}
