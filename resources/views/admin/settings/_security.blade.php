<div class="admin-settings-grid">
    <div class="admin-settings-col">
        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="shield-check" :size="28"/>
                <h2 class="admin-settings-group__title">Защита входа</h2>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Ограничивать попытки входа</span>
                </div>
                <x-admin.switch name="security_limit_logins" :checked="true" label="Ограничивать попытки входа"/>
            </div>

            <div class="admin-row-2 admin-settings-row-2">
                <div class="admin-field">
                    <label class="admin-field__label" for="security-failed-attempts">Неудачных попыток</label>
                    <input class="admin-input" id="security-failed-attempts" type="number" min="1" max="20" value="5">
                </div>

                <div class="admin-field">
                    <label class="admin-field__label" for="security-lockout-time">Время блокировки</label>
                    <div class="admin-select">
                        <select id="security-lockout-time">
                            <option value="15" selected>15 минут</option>
                            <option value="30">30 минут</option>
                            <option value="60">1 час</option>
                        </select>
                        <x-admin.icon name="chevron-down" :size="18"/>
                    </div>
                </div>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">CAPTCHA при подозрительном входе</span>
                </div>
                <x-admin.switch name="security_captcha_suspicious" :checked="true" label="CAPTCHA при подозрительном входе"/>
            </div>
        </section>

        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="monitor" :size="28"/>
                <h2 class="admin-settings-group__title">Сеансы</h2>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="security-idle-timeout">Выход при бездействии</label>
                <div class="admin-select admin-select--lead">
                    <span class="admin-select__lead"><x-admin.icon name="clock" :size="18"/></span>
                    <select id="security-idle-timeout">
                        <option value="15">15 минут</option>
                        <option value="30" selected>30 минут</option>
                        <option value="60">1 час</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Завершать сеансы при смене пароля</span>
                </div>
                <x-admin.switch name="security_sessions_on_password" :checked="true" label="Завершать сеансы при смене пароля"/>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Разрешить вход с нескольких устройств</span>
                </div>
                <x-admin.switch name="security_multi_device" :checked="true" label="Разрешить вход с нескольких устройств"/>
            </div>

            <div class="admin-settings-actions">
                <button type="button" class="admin-btn admin-btn--ghost">
                    <x-admin.icon name="monitor" :size="18"/>
                    Активные сеансы
                </button>
            </div>
        </section>
    </div>

    <div class="admin-settings-col">
        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="two-factor" :size="28"/>
                <h2 class="admin-settings-group__title">Двухфакторная аутентификация</h2>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="security-2fa-roles">Для кого обязательна</label>
                <div class="admin-select">
                    <select id="security-2fa-roles">
                        <option value="staff" selected>Администраторы и модераторы</option>
                        <option value="admins">Только администраторы</option>
                        <option value="all">Все участники</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="security-2fa-method">Способ подтверждения</label>
                <div class="admin-select">
                    <select id="security-2fa-method">
                        <option value="app" selected>Код из приложения</option>
                        <option value="sms">Код по SMS</option>
                        <option value="email">Код на почту</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Разрешить резервные коды</span>
                </div>
                <x-admin.switch name="security_2fa_backup" :checked="true" label="Разрешить резервные коды"/>
            </div>
        </section>

        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="scroll-text" :size="28"/>
                <h2 class="admin-settings-group__title">Журнал событий</h2>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="security-log-retention">Срок хранения записей</label>
                <div class="admin-select">
                    <select id="security-log-retention">
                        <option value="30">30 дней</option>
                        <option value="90" selected>90 дней</option>
                        <option value="365">1 год</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Записывать действия администраторов</span>
                </div>
                <x-admin.switch name="security_log_admin" :checked="true" label="Записывать действия администраторов"/>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Записывать неудачные попытки входа</span>
                </div>
                <x-admin.switch name="security_log_failed" :checked="true" label="Записывать неудачные попытки входа"/>
            </div>

            <div class="admin-settings-actions">
                <button type="button" class="admin-btn admin-btn--ghost">
                    <x-admin.icon name="refresh-cw" :size="18"/>
                    Открыть журнал
                </button>
            </div>
        </section>
    </div>
</div>
