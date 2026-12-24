<?php

declare(strict_types=1);

namespace App\Services;

use App\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Единое хранилище настроек сайта: значения по умолчанию, чтение/запись
 * с приведением типов, шифрование секретов и применение настроек к конфигурации.
 */
class SettingsService
{
    /** @var array<string, mixed>|null */
    private ?array $values = null;

    private const SECRET_KEYS = [
        'integrations.smtp_password',
        'integrations.recaptcha_secret',
    ];

    private const TIMEZONES = [
        'msk' => 'Europe/Moscow',
        'ekb' => 'Asia/Yekaterinburg',
        'nsk' => 'Asia/Novosibirsk',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            // Общие
            'general.site_name' => 'DriveIt',
            'general.site_description' => 'Сообщество автомобилистов. Бортжурналы, маршруты и советы водителей.',
            'general.site_url' => 'https://driveit.site',
            'general.site_email' => 'info@driveit.site',
            'general.language' => 'ru',
            'general.timezone' => 'msk',
            'general.logo' => 'images/rd/navigation/driveit-logo.webp',
            'general.favicon' => 'favicon-32x32.png',
            'general.registration' => true,
            'general.email_verification' => true,
            'general.maintenance' => false,

            // Публикации
            'publications.publisher' => 'verified',
            'publications.edit_own' => true,
            'publications.unpublish_own' => true,
            'publications.scheduled' => true,
            'publications.timezone' => 'msk',
            'publications.default_state' => 'now',
            'publications.title_max' => 120,
            'publications.text_min' => 100,
            'publications.cover_required' => false,
            'publications.photos_limit' => 20,
            'publications.file_size' => 10,
            'publications.formats' => ['jpeg', 'png', 'webp'],
            'publications.compress' => true,

            // Модерация
            'moderation.post_rule' => 'none',
            'moderation.recheck_posts' => true,
            'moderation.reject_reason' => true,
            'moderation.block_repeats' => true,
            'moderation.comment_interval' => 30,
            'moderation.stop_words' => ['казино', 'быстрый заработок'],
            'moderation.comment_rule' => 'first3',
            'moderation.check_links' => true,
            'moderation.recheck_comments' => true,
            'moderation.accept_reports' => true,
            'moderation.report_action' => 'review',
            'moderation.report_threshold' => 3,

            // Уведомления
            'notifications.member_comment_site' => true,
            'notifications.member_comment_mail' => true,
            'notifications.member_reply_site' => true,
            'notifications.member_reply_mail' => true,
            'notifications.member_mention_site' => true,
            'notifications.member_mention_mail' => false,
            'notifications.member_subscriber_site' => true,
            'notifications.member_subscriber_mail' => false,
            'notifications.moderator_report_site' => true,
            'notifications.moderator_report_mail' => true,
            'notifications.moderator_post_review_site' => true,
            'notifications.moderator_post_review_mail' => false,
            'notifications.moderator_comment_review_site' => true,
            'notifications.moderator_comment_review_mail' => false,
            'notifications.moderator_spam_site' => true,
            'notifications.moderator_spam_mail' => true,
            'notifications.frequency' => 'daily',
            'notifications.send_time' => '09:00',
            'notifications.timezone' => 'msk',
            'notifications.member_preferences' => true,
            'notifications.sender_name' => 'DriveIt',
            'notifications.sender_email' => 'no-reply@driveit.site',

            // Безопасность
            'security.limit_logins' => true,
            'security.failed_attempts' => 5,
            'security.lockout_time' => 15,
            'security.captcha_suspicious' => true,
            'security.idle_timeout' => 30,
            'security.sessions_on_password' => true,
            'security.multi_device' => true,
            'security.2fa_roles' => 'staff',
            'security.2fa_method' => 'app',
            'security.2fa_backup' => true,
            'security.log_retention' => 90,
            'security.log_admin' => true,
            'security.log_failed' => true,

            // Интеграции
            'integrations.ga_property_id' => '',
            'integrations.ga_measurement_id' => '',
            'integrations.yandex_metrika_id' => '',
            'integrations.smtp_host' => '',
            'integrations.smtp_port' => 587,
            'integrations.smtp_username' => '',
            'integrations.smtp_password' => '',
            'integrations.recaptcha_site_key' => '',
            'integrations.recaptcha_secret' => '',
            'integrations.recaptcha_registration' => true,
            'integrations.recaptcha_suspicious' => true,

            // SEO
            'seo.sitemap_posts' => true,
            'seo.sitemap_categories' => true,
            'seo.sitemap_static' => true,
            'seo.robots_txt' => "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /user/\n\nsitemap: https://driveit.site/sitemap.xml",

            // Оформление сайта
            'site.banner_enabled' => true,
            'site.banner_title' => 'DriveIt — сообщество автомобилистов',
            'site.banner_subtitle' => 'Бортжурналы, маршруты, статьи и опыт реальных водителей.',
            'site.banner_button_text' => 'Создать пост',
            'site.banner_button_url' => '',
            'site.banner_image' => 'images/rd/photo/hero-mountains.webp',
            'site.contact_email' => '',
            'site.contact_phone' => '',
            'site.contact_address' => '',
            'site.footer_tagline' => 'Сообщество автомобилистов',
            'site.footer_copyright' => '',
            'site.footer_note' => '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->values !== null) {
            return $this->values;
        }

        $defaults = self::defaults();
        $stored = [];

        try {
            if (Schema::hasTable('settings')) {
                foreach (Setting::query()->get(['key', 'value']) as $row) {
                    $stored[$row->key] = $row->value;
                }
            }
        } catch (Throwable) {
            $stored = [];
        }

        $values = [];
        foreach ($defaults as $key => $default) {
            $raw = array_key_exists($key, $stored) ? $stored[$key] : null;
            $values[$key] = $raw === null ? $default : $this->cast($key, $raw, $default);
        }

        return $this->values = $values;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function set(string $key, mixed $value): void
    {
        $defaults = self::defaults();
        $group = explode('.', $key, 2)[0];
        $stored = $this->serialize($key, $value);

        Setting::query()->updateOrCreate(['key' => $key], ['value' => $stored, 'group' => $group]);

        $all = $this->all();
        $all[$key] = $this->cast($key, $stored, $defaults[$key] ?? $value);
        $this->values = $all;
    }

    /**
     * @param array<string, mixed> $values
     */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            $this->set($key, $value);
        }

        $this->apply();
    }

    public function flush(): void
    {
        $this->values = null;
    }

    public function isSecret(string $key): bool
    {
        return in_array($key, self::SECRET_KEYS, true);
    }

    /**
     * Применяет сохранённые настройки к конфигурации Laravel.
     */
    public function apply(): void
    {
        $settings = $this->all();

        $timezone = self::TIMEZONES[$settings['general.timezone']] ?? (string) $settings['general.timezone'];
        config([
            'app.name' => (string) $settings['general.site_name'],
            'app.locale' => (string) $settings['general.language'],
            'app.timezone' => $timezone,
            'mail.from.name' => (string) $settings['notifications.sender_name'],
            'mail.from.address' => (string) $settings['notifications.sender_email'],
            'moderation.stop_words' => (array) $settings['moderation.stop_words'],
            'moderation.flag_links' => (bool) $settings['moderation.check_links'],
            'session.lifetime' => max(1, (int) $settings['security.idle_timeout']),
        ]);

        if (function_exists('date_default_timezone_set')) {
            date_default_timezone_set($timezone);
        }

        if ($settings['integrations.smtp_host'] !== '') {
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => (string) $settings['integrations.smtp_host'],
                'mail.mailers.smtp.port' => (int) $settings['integrations.smtp_port'],
                'mail.mailers.smtp.username' => (string) $settings['integrations.smtp_username'],
                'mail.mailers.smtp.password' => (string) $settings['integrations.smtp_password'],
            ]);
        }

        if ($settings['integrations.recaptcha_site_key'] !== '') {
            config(['recaptcha.public_key' => (string) $settings['integrations.recaptcha_site_key']]);
        }
        if ($settings['integrations.recaptcha_secret'] !== '') {
            config(['recaptcha.private_key' => (string) $settings['integrations.recaptcha_secret']]);
        }
        if ($settings['integrations.ga_property_id'] !== '') {
            config(['analytics.property_id' => (string) $settings['integrations.ga_property_id']]);
        }
        if ($settings['integrations.ga_measurement_id'] !== '') {
            config(['analytics.ga_id' => (string) $settings['integrations.ga_measurement_id']]);
        }
    }

    private function serialize(string $key, mixed $value): string
    {
        if (is_bool($value)) {
            $stored = $value ? '1' : '0';
        } elseif (is_array($value)) {
            $stored = json_encode($value, JSON_UNESCAPED_UNICODE) ?: '[]';
        } else {
            $stored = (string) $value;
        }

        if ($this->isSecret($key) && $stored !== '') {
            return Crypt::encryptString($stored);
        }

        return $stored;
    }

    private function cast(string $key, string $raw, mixed $default): mixed
    {
        if ($this->isSecret($key)) {
            if ($raw === '') {
                return '';
            }
            try {
                return Crypt::decryptString($raw);
            } catch (Throwable) {
                return $raw;
            }
        }

        if (is_bool($default)) {
            return in_array($raw, ['1', 'true', 'on', 'yes'], true);
        }
        if (is_int($default)) {
            return (int) $raw;
        }
        if (is_array($default)) {
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : $default;
        }

        return $raw;
    }
}
