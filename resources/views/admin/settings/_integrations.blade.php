<div class="admin-settings-grid">
    <div class="admin-settings-col">
        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="bar-chart" :size="28"/>
                <h2 class="admin-settings-group__title">Аналитика</h2>
            </div>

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
                    <span class="admin-integration-status"><span class="admin-dot" aria-hidden="true"></span>Подключено</span>
                </div>
                <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm">
                    <x-admin.icon name="settings" :size="16"/>
                    Настроить
                </button>
            </div>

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
                    <span class="admin-integration-status"><span class="admin-dot" aria-hidden="true"></span>Подключено</span>
                </div>
                <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm">
                    <x-admin.icon name="settings" :size="16"/>
                    Настроить
                </button>
            </div>
        </section>

        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="mail" :size="28"/>
                <h2 class="admin-settings-group__title">Почта</h2>
            </div>

            <div class="admin-integration-row">
                <span class="admin-service-logo admin-service-logo--smtp" aria-hidden="true">
                    <x-admin.icon name="mail" :size="22"/>
                </span>
                <div class="admin-integration-info">
                    <span class="admin-integration-name">SMTP</span>
                    <span class="admin-integration-status"><span class="admin-dot" aria-hidden="true"></span>Подключено</span>
                </div>
                <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm">
                    <x-admin.icon name="settings" :size="16"/>
                    Настроить
                </button>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="integrations-sender-email">Адрес отправителя</label>
                <input class="admin-input" id="integrations-sender-email" type="email" value="no-reply@driveit.site">
            </div>

            <div class="admin-settings-actions">
                <button type="button" class="admin-btn admin-btn--ghost">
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

            <div class="admin-integration-row">
                <span class="admin-service-logo admin-service-logo--vk" aria-hidden="true">VK</span>
                <div class="admin-integration-info">
                    <span class="admin-integration-name">VK ID</span>
                    <span class="admin-integration-status"><span class="admin-dot" aria-hidden="true"></span>Подключено</span>
                </div>
                <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm">
                    <x-admin.icon name="settings" :size="16"/>
                    Настроить
                </button>
            </div>

            <div class="admin-integration-row">
                <span class="admin-service-logo admin-service-logo--yandex" aria-hidden="true">Я</span>
                <div class="admin-integration-info">
                    <span class="admin-integration-name">Яндекс ID</span>
                    <span class="admin-integration-status"><span class="admin-dot admin-dot--off" aria-hidden="true"></span>Не подключено</span>
                </div>
                <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm">
                    <x-admin.icon name="plus" :size="16"/>
                    Подключить
                </button>
            </div>
        </section>

        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="shield-check" :size="28"/>
                <h2 class="admin-settings-group__title">Защита от спама</h2>
            </div>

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
                    <span class="admin-integration-status"><span class="admin-dot" aria-hidden="true"></span>Подключено</span>
                </div>
                <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm">
                    <x-admin.icon name="settings" :size="16"/>
                    Настроить
                </button>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">При регистрации</span>
                </div>
                <x-admin.switch name="integrations_recaptcha_registration" :checked="true" label="При регистрации"/>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">При подозрительном входе</span>
                </div>
                <x-admin.switch name="integrations_recaptcha_suspicious" :checked="true" label="При подозрительном входе"/>
            </div>
        </section>
    </div>
</div>
