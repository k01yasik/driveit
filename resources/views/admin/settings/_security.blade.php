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
                <x-admin.switch name="security_limit_logins" :checked="$values['security.limit_logins']" label="Ограничивать попытки входа"/>
            </div>

            <div class="admin-row-2 admin-settings-row-2">
                <div class="admin-field">
                    <label class="admin-field__label" for="security-failed-attempts">Неудачных попыток</label>
                    <input class="admin-input" id="security-failed-attempts" name="security_failed_attempts" type="number" min="1" max="20" value="{{ $values['security.failed_attempts'] }}">
                </div>

                <div class="admin-field">
                    <label class="admin-field__label" for="security-lockout-time">Время блокировки</label>
                    <div class="admin-select">
                        <select id="security-lockout-time" name="security_lockout_time">
                            <option value="15" @selected((int) $values['security.lockout_time'] === 15)>15 минут</option>
                            <option value="30" @selected((int) $values['security.lockout_time'] === 30)>30 минут</option>
                            <option value="60" @selected((int) $values['security.lockout_time'] === 60)>1 час</option>
                        </select>
                        <x-admin.icon name="chevron-down" :size="18"/>
                    </div>
                </div>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">CAPTCHA при подозрительном входе</span>
                </div>
                <x-admin.switch name="security_captcha_suspicious" :checked="$values['security.captcha_suspicious']" label="CAPTCHA при подозрительном входе"/>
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
                    <select id="security-idle-timeout" name="security_idle_timeout">
                        <option value="15" @selected((int) $values['security.idle_timeout'] === 15)>15 минут</option>
                        <option value="30" @selected((int) $values['security.idle_timeout'] === 30)>30 минут</option>
                        <option value="60" @selected((int) $values['security.idle_timeout'] === 60)>1 час</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Завершать сеансы при смене пароля</span>
                </div>
                <x-admin.switch name="security_sessions_on_password" :checked="$values['security.sessions_on_password']" label="Завершать сеансы при смене пароля"/>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Разрешить вход с нескольких устройств</span>
                </div>
                <x-admin.switch name="security_multi_device" :checked="$values['security.multi_device']" label="Разрешить вход с нескольких устройств"/>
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
                    <select id="security-2fa-roles" name="security_2fa_roles">
                        <option value="staff" @selected($values['security.2fa_roles'] === 'staff')>Администраторы и модераторы</option>
                        <option value="admins" @selected($values['security.2fa_roles'] === 'admins')>Только администраторы</option>
                        <option value="all" @selected($values['security.2fa_roles'] === 'all')>Все участники</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="security-2fa-method">Способ подтверждения</label>
                <div class="admin-select">
                    <select id="security-2fa-method" name="security_2fa_method">
                        <option value="app" @selected($values['security.2fa_method'] === 'app')>Код из приложения</option>
                        <option value="sms" @selected($values['security.2fa_method'] === 'sms')>Код по SMS</option>
                        <option value="email" @selected($values['security.2fa_method'] === 'email')>Код на почту</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Разрешить резервные коды</span>
                </div>
                <x-admin.switch name="security_2fa_backup" :checked="$values['security.2fa_backup']" label="Разрешить резервные коды"/>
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
                    <select id="security-log-retention" name="security_log_retention">
                        <option value="30" @selected((int) $values['security.log_retention'] === 30)>30 дней</option>
                        <option value="90" @selected((int) $values['security.log_retention'] === 90)>90 дней</option>
                        <option value="365" @selected((int) $values['security.log_retention'] === 365)>1 год</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Записывать действия администраторов</span>
                </div>
                <x-admin.switch name="security_log_admin" :checked="$values['security.log_admin']" label="Записывать действия администраторов"/>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Записывать неудачные попытки входа</span>
                </div>
                <x-admin.switch name="security_log_failed" :checked="$values['security.log_failed']" label="Записывать неудачные попытки входа"/>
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
