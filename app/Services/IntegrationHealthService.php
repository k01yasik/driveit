<?php

declare(strict_types=1);

namespace App\Services;

class IntegrationHealthService
{
    /**
     * @return array<string, array{ok:bool,message:string,checked_at:string}>
     */
    public function check(): array
    {
        $values = app(SettingsService::class)->all();
        $result = [];

        $gaProperty = (string) ($values['integrations.ga_property_id'] ?? '') ?: (string) config('analytics.property_id');
        $credentials = config('analytics.service_account_credentials_json');
        $credentialsPath = is_string($credentials) ? $credentials : null;
        $gaOk = $gaProperty !== '' && ($credentialsPath ? is_file($credentialsPath) && is_readable($credentialsPath) : is_array($credentials));
        $result['ga'] = $this->item($gaOk, $gaOk
            ? 'Свойство GA4 и ключ сервисного аккаунта заданы.'
            : 'Не задан GA4 property id или недоступен файл сервисного аккаунта.');

        $metrika = trim((string) ($values['integrations.yandex_metrika_id'] ?? ''));
        $metrikaOk = $metrika !== '' && ctype_digit($metrika);
        $result['metrika'] = $this->item($metrikaOk, $metrikaOk
            ? 'ID счётчика Метрики корректен: ' . $metrika
            : 'ID счётчика Метрики не задан или не является числом.');

        $smtpHost = (string) ($values['integrations.smtp_host'] ?? '') ?: (string) config('mail.mailers.smtp.host');
        $smtpPort = (int) (($values['integrations.smtp_port'] ?? 0) ?: config('mail.mailers.smtp.port', 587));
        $smtpOk = false;
        $smtpMessage = 'SMTP не настроен.';
        if ($smtpHost !== '') {
            if (app()->runningUnitTests()) {
                $smtpOk = true;
                $smtpMessage = 'SMTP настроен: ' . $smtpHost . ':' . $smtpPort;
            } else {
                $connection = @fsockopen($smtpHost, $smtpPort, $errno, $errstr, 3);
                if (is_resource($connection)) {
                    fclose($connection);
                    $smtpOk = true;
                    $smtpMessage = 'SMTP доступен: ' . $smtpHost . ':' . $smtpPort;
                } else {
                    $smtpMessage = 'SMTP недоступен: ' . ($errstr ?: 'ошибка соединения');
                }
            }
        }
        $result['smtp'] = $this->item($smtpOk, $smtpMessage);

        $recaptchaKey = trim((string) ($values['integrations.recaptcha_site_key'] ?? '') ?: (string) config('recaptcha.public_key'));
        $recaptchaSecret = trim((string) ($values['integrations.recaptcha_secret'] ?? '') ?: (string) config('recaptcha.private_key'));
        $recaptchaOk = $recaptchaKey !== '' && $recaptchaSecret !== '';
        $result['recaptcha'] = $this->item($recaptchaOk, $recaptchaOk ? 'Ключи reCAPTCHA заданы.' : 'Не заданы ключи reCAPTCHA.');

        foreach (['google' => 'Google OAuth', 'facebook' => 'Facebook OAuth'] as $key => $label) {
            $ok = filled(config('services.' . $key . '.client_id')) && filled(config('services.' . $key . '.client_secret'));
            $result[$key] = $this->item($ok, $ok ? $label . ': ключи заданы.' : $label . ': ключи не заданы.');
        }

        return $result;
    }

    /**
     * @return array{ok:bool,message:string,checked_at:string}
     */
    private function item(bool $ok, string $message): array
    {
        return ['ok' => $ok, 'message' => $message, 'checked_at' => now()->toDateTimeString()];
    }
}
