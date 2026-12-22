<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\IntegrationHealthService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class SettingsController extends Controller
{
    private const TABS = ['general', 'publications', 'moderation', 'notifications', 'security', 'integrations'];

    public function __construct(private readonly SettingsService $settings)
    {
    }

    public function general(): View
    {
        return $this->page('general');
    }

    public function publications(): View
    {
        return $this->page('publications');
    }

    public function moderation(): View
    {
        return $this->page('moderation');
    }

    public function notifications(): View
    {
        return $this->page('notifications');
    }

    public function security(): View
    {
        return $this->page('security');
    }

    public function integrations(): View
    {
        return $this->page('integrations', [
            'statuses' => $this->integrationStatuses(),
            'health' => (array) $this->settings->get('integrations.health', []),
        ]);
    }

    public function checkIntegrations(IntegrationHealthService $health): RedirectResponse
    {
        $result = $health->check();
        $this->settings->setMany(['integrations.health' => $result]);

        return redirect()->route('admin.settings.integrations')->with('admin_status', 'Проверка подключений выполнена.');
    }

    public function update(Request $request, string $tab): RedirectResponse
    {
        $pairs = match ($tab) {
            'general' => $this->updateGeneral($request),
            'publications' => $this->updatePublications($request),
            'moderation' => $this->updateModeration($request),
            'notifications' => $this->updateNotifications($request),
            'security' => $this->updateSecurity($request),
            'integrations' => $this->updateIntegrations($request),
            default => abort(404),
        };

        $this->settings->setMany($pairs);

        return redirect()->route($this->routeFor($tab))->with('admin_status', 'Настройки сохранены.');
    }

    public function testMail(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'test_email' => ['required', 'email', 'max:255'],
        ]);

        try {
            $siteName = (string) $this->settings->get('general.site_name', 'DriveIt');
            Mail::raw('Тестовое письмо от ' . $siteName . '. Настройки почты работают.', function ($message) use ($data, $siteName): void {
                $message->to($data['test_email'])->subject('Тестовое письмо — ' . $siteName);
            });

            return back()->with('admin_status', 'Тестовое письмо отправлено на ' . $data['test_email'] . '.');
        } catch (Throwable $exception) {
            return back()->withErrors(['test_email' => 'Не удалось отправить письмо: ' . $exception->getMessage()]);
        }
    }

    public function deleteStopWord(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'word' => ['required', 'string', 'max:100'],
        ]);

        $words = (array) $this->settings->get('moderation.stop_words', []);
        $filtered = array_values(array_filter($words, static fn ($word): bool => (string) $word !== $data['word']));
        $this->settings->setMany(['moderation.stop_words' => $filtered]);

        return back()->with('admin_status', 'Стоп-слово удалено.');
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function page(string $tab, array $extra = []): View
    {
        return view('admin.settings.' . $tab, array_merge([
            'values' => $this->settings->all(),
            'currentTab' => $tab,
        ], $extra));
    }

    private function routeFor(string $tab): string
    {
        return $tab === 'general' ? 'admin.settings' : 'admin.settings.' . $tab;
    }

    /**
     * @return array<string, mixed>
     */
    private function updateGeneral(Request $request): array
    {
        $data = $request->validate([
            'settings_site_name' => ['required', 'string', 'max:100'],
            'settings_site_description' => ['nullable', 'string', 'max:500'],
            'settings_site_url' => ['required', 'url', 'max:255'],
            'settings_site_email' => ['required', 'email', 'max:255'],
            'settings_language' => ['required', Rule::in(['ru', 'en'])],
            'settings_timezone' => ['required', Rule::in(['msk', 'ekb', 'nsk'])],
            'settings_logo_upload' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'settings_favicon_upload' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg,ico', 'max:2048'],
        ]);

        $pairs = [
            'general.site_name' => $data['settings_site_name'],
            'general.site_description' => (string) ($data['settings_site_description'] ?? ''),
            'general.site_url' => $data['settings_site_url'],
            'general.site_email' => $data['settings_site_email'],
            'general.language' => $data['settings_language'],
            'general.timezone' => $data['settings_timezone'],
            'general.registration' => $request->boolean('settings_registration'),
            'general.email_verification' => $request->boolean('settings_email_verification'),
            'general.maintenance' => $request->boolean('settings_maintenance'),
        ];

        if ($request->hasFile('settings_logo_upload')) {
            $pairs['general.logo'] = $this->storeUpload($request->file('settings_logo_upload'), 'logo');
        }
        if ($request->hasFile('settings_favicon_upload')) {
            $pairs['general.favicon'] = $this->storeUpload($request->file('settings_favicon_upload'), 'favicon');
        }

        return $pairs;
    }

    /**
     * @return array<string, mixed>
     */
    private function updatePublications(Request $request): array
    {
        $data = $request->validate([
            'publications_publisher' => ['required', Rule::in(['verified', 'all', 'admins'])],
            'publications_timezone' => ['required', Rule::in(['msk', 'ekb', 'nsk'])],
            'publications_default_state' => ['required', Rule::in(['now', 'scheduled', 'draft'])],
            'publications_title_max' => ['required', 'integer', 'min:10', 'max:300'],
            'publications_text_min' => ['required', 'integer', 'min:0', 'max:100000'],
            'publications_photos_limit' => ['required', 'integer', 'min:1', 'max:50'],
            'publications_file_size' => ['required', 'integer', 'min:1', 'max:100'],
            'publications_formats' => ['required', 'array', 'min:1'],
            'publications_formats.*' => ['string', Rule::in(['jpeg', 'png', 'webp'])],
        ]);

        return [
            'publications.publisher' => $data['publications_publisher'],
            'publications.edit_own' => $request->boolean('publications_edit_own'),
            'publications.unpublish_own' => $request->boolean('publications_unpublish_own'),
            'publications.scheduled' => $request->boolean('publications_scheduled'),
            'publications.timezone' => $data['publications_timezone'],
            'publications.default_state' => $data['publications_default_state'],
            'publications.title_max' => (int) $data['publications_title_max'],
            'publications.text_min' => (int) $data['publications_text_min'],
            'publications.cover_required' => $request->boolean('publications_cover_required'),
            'publications.photos_limit' => (int) $data['publications_photos_limit'],
            'publications.file_size' => (int) $data['publications_file_size'],
            'publications.formats' => array_values(array_unique($data['publications_formats'])),
            'publications.compress' => $request->boolean('publications_compress'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function updateModeration(Request $request): array
    {
        $data = $request->validate([
            'moderation_post_rule' => ['required', Rule::in(['first', 'all', 'none'])],
            'moderation_comment_interval' => ['required', 'integer', 'min:0', 'max:3600'],
            'moderation_stop_words' => ['nullable', 'string', 'max:2000'],
            'moderation_comment_rule' => ['required', Rule::in(['first3', 'all', 'links'])],
            'moderation_report_action' => ['required', Rule::in(['review', 'hide', 'notify'])],
            'moderation_report_threshold' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $words = preg_split('/[\r\n,]+/u', (string) ($data['moderation_stop_words'] ?? '')) ?: [];
        $words = array_values(array_unique(array_filter(array_map(static fn (string $word): string => mb_strtolower(trim($word)), $words))));

        return [
            'moderation.post_rule' => $data['moderation_post_rule'],
            'moderation.recheck_posts' => $request->boolean('moderation_recheck_posts'),
            'moderation.reject_reason' => $request->boolean('moderation_reject_reason'),
            'moderation.block_repeats' => $request->boolean('moderation_block_repeats'),
            'moderation.comment_interval' => (int) $data['moderation_comment_interval'],
            'moderation.stop_words' => $words,
            'moderation.comment_rule' => $data['moderation_comment_rule'],
            'moderation.check_links' => $request->boolean('moderation_check_links'),
            'moderation.recheck_comments' => $request->boolean('moderation_recheck_comments'),
            'moderation.accept_reports' => $request->boolean('moderation_accept_reports'),
            'moderation.report_action' => $data['moderation_report_action'],
            'moderation.report_threshold' => (int) $data['moderation_report_threshold'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function updateNotifications(Request $request): array
    {
        $data = $request->validate([
            'notifications_frequency' => ['required', Rule::in(['daily', 'weekly', 'instant'])],
            'notifications_send_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'notifications_timezone' => ['required', Rule::in(['msk', 'ekb', 'nsk'])],
            'notifications_sender_name' => ['required', 'string', 'max:100'],
            'notifications_sender_email' => ['required', 'email', 'max:255'],
        ]);

        $pairs = [
            'notifications.frequency' => $data['notifications_frequency'],
            'notifications.send_time' => $data['notifications_send_time'],
            'notifications.timezone' => $data['notifications_timezone'],
            'notifications.member_preferences' => $request->boolean('notifications_member_preferences'),
            'notifications.sender_name' => $data['notifications_sender_name'],
            'notifications.sender_email' => $data['notifications_sender_email'],
        ];

        foreach ([
            'member_comment', 'member_reply', 'member_mention', 'member_subscriber',
            'moderator_report', 'moderator_post_review', 'moderator_comment_review', 'moderator_spam',
        ] as $event) {
            foreach (['site', 'mail'] as $channel) {
                $name = 'notifications_' . $event . '_' . $channel;
                $pairs['notifications.' . $event . '_' . $channel] = $request->boolean($name);
            }
        }

        return $pairs;
    }

    /**
     * @return array<string, mixed>
     */
    private function updateSecurity(Request $request): array
    {
        $data = $request->validate([
            'security_failed_attempts' => ['required', 'integer', 'min:1', 'max:20'],
            'security_lockout_time' => ['required', Rule::in(['15', '30', '60'])],
            'security_idle_timeout' => ['required', Rule::in(['15', '30', '60'])],
            'security_2fa_roles' => ['required', Rule::in(['staff', 'admins', 'all'])],
            'security_2fa_method' => ['required', Rule::in(['app'])],
            'security_log_retention' => ['required', Rule::in(['30', '90', '365'])],
        ]);

        return [
            'security.limit_logins' => $request->boolean('security_limit_logins'),
            'security.failed_attempts' => (int) $data['security_failed_attempts'],
            'security.lockout_time' => (int) $data['security_lockout_time'],
            'security.captcha_suspicious' => $request->boolean('security_captcha_suspicious'),
            'security.idle_timeout' => (int) $data['security_idle_timeout'],
            'security.sessions_on_password' => $request->boolean('security_sessions_on_password'),
            'security.multi_device' => $request->boolean('security_multi_device'),
            'security.2fa_roles' => $data['security_2fa_roles'],
            'security.2fa_method' => $data['security_2fa_method'],
            'security.2fa_backup' => $request->boolean('security_2fa_backup'),
            'security.log_retention' => (int) $data['security_log_retention'],
            'security.log_admin' => $request->boolean('security_log_admin'),
            'security.log_failed' => $request->boolean('security_log_failed'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function updateIntegrations(Request $request): array
    {
        $data = $request->validate([
            'integrations_ga_property_id' => ['nullable', 'string', 'max:100'],
            'integrations_ga_measurement_id' => ['nullable', 'string', 'max:100'],
            'integrations_yandex_metrika_id' => ['nullable', 'string', 'max:100'],
            'integrations_smtp_host' => ['nullable', 'string', 'max:255'],
            'integrations_smtp_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'integrations_smtp_username' => ['nullable', 'string', 'max:255'],
            'integrations_smtp_password' => ['nullable', 'string', 'max:500'],
            'integrations_sender_email' => ['required', 'email', 'max:255'],
            'integrations_recaptcha_site_key' => ['nullable', 'string', 'max:255'],
            'integrations_recaptcha_secret' => ['nullable', 'string', 'max:500'],
        ]);

        $pairs = [
            'integrations.ga_property_id' => trim((string) ($data['integrations_ga_property_id'] ?? '')),
            'integrations.ga_measurement_id' => trim((string) ($data['integrations_ga_measurement_id'] ?? '')),
            'integrations.yandex_metrika_id' => trim((string) ($data['integrations_yandex_metrika_id'] ?? '')),
            'integrations.smtp_host' => trim((string) ($data['integrations_smtp_host'] ?? '')),
            'integrations.smtp_port' => (int) ($data['integrations_smtp_port'] ?? 587),
            'integrations.smtp_username' => trim((string) ($data['integrations_smtp_username'] ?? '')),
            'notifications.sender_email' => $data['integrations_sender_email'],
            'integrations.recaptcha_site_key' => trim((string) ($data['integrations_recaptcha_site_key'] ?? '')),
            'integrations.recaptcha_registration' => $request->boolean('integrations_recaptcha_registration'),
            'integrations.recaptcha_suspicious' => $request->boolean('integrations_recaptcha_suspicious'),
        ];

        // Секреты не затираем пустым полем: в интерфейсе они не показываются.
        $smtpPassword = trim((string) ($data['integrations_smtp_password'] ?? ''));
        if ($smtpPassword !== '') {
            $pairs['integrations.smtp_password'] = $smtpPassword;
        }
        $recaptchaSecret = trim((string) ($data['integrations_recaptcha_secret'] ?? ''));
        if ($recaptchaSecret !== '') {
            $pairs['integrations.recaptcha_secret'] = $recaptchaSecret;
        }

        return $pairs;
    }

    /**
     * @return array<string, bool>
     */
    private function integrationStatuses(): array
    {
        $values = $this->settings->all();

        $gaProperty = (string) ($values['integrations.ga_property_id'] ?? '');
        $credentials = config('analytics.service_account_credentials_json');
        $hasCredentials = is_array($credentials)
            || (is_string($credentials) && $credentials !== '' && is_file($credentials) && is_readable($credentials));

        $smtpHost = (string) ($values['integrations.smtp_host'] ?? '');
        $smtpConfigured = $smtpHost !== ''
            || (filled(config('mail.mailers.smtp.username')) && filled(config('mail.mailers.smtp.password')));

        $recaptchaPublic = (string) ($values['integrations.recaptcha_site_key'] ?? '') ?: (string) config('recaptcha.public_key');
        $recaptchaSecret = (string) ($values['integrations.recaptcha_secret'] ?? '') ?: (string) config('recaptcha.private_key');

        return [
            'ga' => ($gaProperty !== '' || filled(config('analytics.property_id'))) && $hasCredentials,
            'metrika' => (string) ($values['integrations.yandex_metrika_id'] ?? '') !== '',
            'smtp' => $smtpConfigured,
            'recaptcha' => $recaptchaPublic !== '' && $recaptchaSecret !== '',
            'google' => filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
            'facebook' => filled(config('services.facebook.client_id')) && filled(config('services.facebook.client_secret')),
        ];
    }

    private function storeUpload(\Illuminate\Http\UploadedFile $file, string $prefix): string
    {
        $directory = public_path('images/settings');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
        $name = $prefix . '-' . Str::lower(Str::random(12)) . '.' . $extension;
        $file->move($directory, $name);

        return 'images/settings/' . $name;
    }
}
