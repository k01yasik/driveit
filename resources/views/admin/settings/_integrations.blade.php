@php
    $serviceStatus = static fn (bool $connected): array => $connected
        ? ['Подключено', 'admin-dot', 'Настроить']
        : ['Не подключено', 'admin-dot admin-dot--off', 'Подключить'];
@endphp

<form method="POST" action="{{ route('admin.settings.integrations.check') }}" style="margin-bottom:16px;">
    @csrf
    <button type="submit" class="admin-btn admin-btn--secondary">Проверить подключения</button>
</form>
@if (!empty($health))
    <div class="admin-panel" style="margin-bottom:16px; padding:12px;">
        <h3>Результаты последней проверки</h3>
        @foreach ($health as $key => $item)
            <p>
                <strong>{{ $key }}</strong>:
                {{ !empty($item['ok']) ? 'OK' : 'Ошибка' }} —
                {{ $item['message'] ?? '' }}
                <small>({{ $item['checked_at'] ?? '' }})</small>
            </p>
        @endforeach
    </div>
@endif

<div class="admin-settings-grid">
    <div class="admin-settings-col">
        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="bar-chart" :size="28"/>
                <h2 class="admin-settings-group__title">Аналитика</h2>
            </div>

            @php [$gaLabel, $gaDot, $gaAction] = $serviceStatus($statuses['ga']); @endphp
            <div class="admin-integration-row">
                <span class="admin-service-logo" aria-hidden="true">
                    <svg width="36" height="36" viewBox="0 0 36 36" focusable="false">
                        <rect x="4" y="20" width="8" height="12" rx="4" fill="#F9AB00"/>
                        <rect x="14" y="12" width="8" height="20" rx="4" fill="#F9AB00"/>
                        <rect x="24" y="4" width="8" height="28" rx="4" fill="#E37400"/>
                    </svg>
                </span>
                <div class="admin-integration-info">
                    <span class="admin-integration-name">Google Analytics 4</span>
                    <span class="admin-integration-status"><span class="{{ $gaDot }}" aria-hidden="true"></span>{{ $gaLabel }}</span>
                </div>
                <span class="admin-btn admin-btn--secondary admin-btn--sm">{{ $gaAction }}</span>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="integrations-ga-property">Property ID GA4</label>
                <input class="admin-input" id="integrations-ga-property" name="integrations_ga_property_id" type="text" value="{{ $values['integrations.ga_property_id'] }}" placeholder="123456789">
            </div>
            <div class="admin-field">
                <label class="admin-field__label" for="integrations-ga-measurement">Идентификатор счётчика</label>
                <input class="admin-input" id="integrations-ga-measurement" name="integrations_ga_measurement_id" type="text" value="{{ $values['integrations.ga_measurement_id'] }}" placeholder="G-XXXXXXX">
            </div>

            @php [$metrikaLabel, $metrikaDot, $metrikaAction] = $serviceStatus($statuses['metrika']); @endphp
            <div class="admin-integration-row">
                <span class="admin-service-logo" aria-hidden="true">
                    <svg width="36" height="36" viewBox="0 0 36 36" focusable="false">
                        <rect x="4" y="18" width="7" height="14" rx="3.5" fill="#5282FF"/>
                        <rect x="14.5" y="10" width="7" height="22" rx="3.5" fill="#FF5C7A"/>
                        <rect x="25" y="4" width="7" height="28" rx="3.5" fill="#FFCC00"/>
                    </svg>
                </span>
                <div class="admin-integration-info">
                    <span class="admin-integration-name">Яндекс Метрика</span>
                    <span class="admin-integration-status"><span class="{{ $metrikaDot }}" aria-hidden="true"></span>{{ $metrikaLabel }}</span>
                </div>
                <span class="admin-btn admin-btn--secondary admin-btn--sm">{{ $metrikaAction }}</span>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="integrations-metrika-id">Номер счётчика Метрики</label>
                <input class="admin-input" id="integrations-metrika-id" name="integrations_yandex_metrika_id" type="text" value="{{ $values['integrations.yandex_metrika_id'] }}" placeholder="12345678">
            </div>
        </section>

        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="mail" :size="28"/>
                <h2 class="admin-settings-group__title">Почта</h2>
            </div>

            @php [$smtpLabel, $smtpDot, $smtpAction] = $serviceStatus($statuses['smtp']); @endphp
            <div class="admin-integration-row">
                <span class="admin-service-logo admin-service-logo--smtp" aria-hidden="true">
                    <x-admin.icon name="mail" :size="22"/>
                </span>
                <div class="admin-integration-info">
                    <span class="admin-integration-name">SMTP</span>
                    <span class="admin-integration-status"><span class="{{ $smtpDot }}" aria-hidden="true"></span>{{ $smtpLabel }}</span>
                </div>
                <span class="admin-btn admin-btn--secondary admin-btn--sm">{{ $smtpAction }}</span>
            </div>

            <div class="admin-row-2">
                <div class="admin-field">
                    <label class="admin-field__label" for="integrations-smtp-host">SMTP-сервер</label>
                    <input class="admin-input" id="integrations-smtp-host" name="integrations_smtp_host" type="text" value="{{ $values['integrations.smtp_host'] }}" placeholder="smtp.example.com">
                </div>
                <div class="admin-field">
                    <label class="admin-field__label" for="integrations-smtp-port">Порт</label>
                    <input class="admin-input" id="integrations-smtp-port" name="integrations_smtp_port" type="number" min="1" max="65535" value="{{ $values['integrations.smtp_port'] }}">
                </div>
            </div>
            <div class="admin-row-2">
                <div class="admin-field">
                    <label class="admin-field__label" for="integrations-smtp-user">Логин SMTP</label>
                    <input class="admin-input" id="integrations-smtp-user" name="integrations_smtp_username" type="text" value="{{ $values['integrations.smtp_username'] }}">
                </div>
                <div class="admin-field">
                    <label class="admin-field__label" for="integrations-smtp-password">Пароль SMTP</label>
                    <input class="admin-input" id="integrations-smtp-password" name="integrations_smtp_password" type="password" value="" placeholder="{{ $values['integrations.smtp_password'] !== '' ? '••••••••' : 'Не задан' }}" autocomplete="new-password">
                </div>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="integrations-sender-email">Адрес отправителя</label>
                <input class="admin-input" id="integrations-sender-email" name="integrations_sender_email" type="email" value="{{ $values['notifications.sender_email'] }}">
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="integrations-test-email">Куда отправить тестовое письмо</label>
                <input class="admin-input" id="integrations-test-email" name="test_email" type="email" value="{{ auth()->user()?->email }}">
            </div>

            <div class="admin-settings-actions">
                <button type="submit" formaction="{{ route('admin.settings.test-mail') }}" class="admin-btn admin-btn--ghost">
                    <x-admin.icon name="send" :size="18"/>
                    Отправить тестовое письмо
                </button>
            </div>
        </section>
    </div>

    <div class="admin-settings-col">
        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="key" :size="28"/>
                <h2 class="admin-settings-group__title">Вход через соцсети</h2>
            </div>

            @php [$googleLabel, $googleDot, $googleAction] = $serviceStatus($statuses['google']); @endphp
            <div class="admin-integration-row">
                <span class="admin-service-logo admin-service-logo--google" aria-hidden="true">G</span>
                <div class="admin-integration-info">
                    <span class="admin-integration-name">Google</span>
                    <span class="admin-integration-status"><span class="{{ $googleDot }}" aria-hidden="true"></span>{{ $googleLabel }}</span>
                </div>
                <span class="admin-btn admin-btn--secondary admin-btn--sm">{{ $googleAction }}</span>
            </div>

            @php [$facebookLabel, $facebookDot, $facebookAction] = $serviceStatus($statuses['facebook']); @endphp
            <div class="admin-integration-row">
                <span class="admin-service-logo admin-service-logo--facebook" aria-hidden="true">f</span>
                <div class="admin-integration-info">
                    <span class="admin-integration-name">Facebook</span>
                    <span class="admin-integration-status"><span class="{{ $facebookDot }}" aria-hidden="true"></span>{{ $facebookLabel }}</span>
                </div>
                <span class="admin-btn admin-btn--secondary admin-btn--sm">{{ $facebookAction }}</span>
            </div>
            <p class="admin-field__hint">Ключи Google и Facebook задаются переменными окружения GOOGLE_CLIENT_ID / FACEBOOK_CLIENT_ID.</p>
        </section>

        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="shield-check" :size="28"/>
                <h2 class="admin-settings-group__title">Защита от спама</h2>
            </div>

            @php [$recaptchaLabel, $recaptchaDot, $recaptchaAction] = $serviceStatus($statuses['recaptcha']); @endphp
            <div class="admin-integration-row">
                <span class="admin-service-logo" aria-hidden="true">
                    <svg width="40" height="40" viewBox="0 0 40 40" focusable="false">
                        <circle cx="20" cy="20" r="18" fill="#EEF3FB"/>
                        <path d="M20 10a10 10 0 0 1 8.66 5" fill="none" stroke="#4285F4" stroke-width="4" stroke-linecap="round"/>
                        <path d="M28.66 15v-5h-5" fill="none" stroke="#4285F4" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M20 30a10 10 0 0 1-8.66-5" fill="none" stroke="#9AA0A6" stroke-width="4" stroke-linecap="round"/>
                        <path d="M11.34 25v5h5" fill="none" stroke="#9AA0A6" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <div class="admin-integration-info">
                    <span class="admin-integration-name">Google reCAPTCHA</span>
                    <span class="admin-integration-status"><span class="{{ $recaptchaDot }}" aria-hidden="true"></span>{{ $recaptchaLabel }}</span>
                </div>
                <span class="admin-btn admin-btn--secondary admin-btn--sm">{{ $recaptchaAction }}</span>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="integrations-recaptcha-site">Ключ сайта reCAPTCHA</label>
                <input class="admin-input" id="integrations-recaptcha-site" name="integrations_recaptcha_site_key" type="text" value="{{ $values['integrations.recaptcha_site_key'] }}">
            </div>
            <div class="admin-field">
                <label class="admin-field__label" for="integrations-recaptcha-secret">Секретный ключ reCAPTCHA</label>
                <input class="admin-input" id="integrations-recaptcha-secret" name="integrations_recaptcha_secret" type="password" value="" placeholder="{{ $values['integrations.recaptcha_secret'] !== '' ? '••••••••' : 'Не задан' }}" autocomplete="new-password">
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">При регистрации</span>
                </div>
                <x-admin.switch name="integrations_recaptcha_registration" :checked="$values['integrations.recaptcha_registration']" label="При регистрации"/>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">При подозрительном входе</span>
                </div>
                <x-admin.switch name="integrations_recaptcha_suspicious" :checked="$values['integrations.recaptcha_suspicious']" label="При подозрительном входе"/>
            </div>
        </section>
    </div>
</div>
