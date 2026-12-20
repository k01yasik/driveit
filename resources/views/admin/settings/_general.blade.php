<div class="admin-settings-grid">
    <div class="admin-settings-col">
        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="globe" :size="28"/>
                <h2 class="admin-settings-group__title">Основные данные</h2>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="settings-site-name">Название сайта</label>
                <input class="admin-input" id="settings-site-name" type="text" value="DriveIt">
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="settings-site-description">Описание сайта</label>
                <textarea class="admin-textarea" id="settings-site-description" rows="3">Сообщество автомобилистов. Бортжурналы, маршруты и советы водителей.</textarea>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="settings-site-url">Адрес сайта</label>
                <div class="admin-input-wrap admin-input-wrap--icon">
                    <span class="admin-input-wrap__icon"><x-admin.icon name="link" :size="18"/></span>
                    <input class="admin-input" id="settings-site-url" type="url" value="https://driveit.site">
                </div>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="settings-site-email">Почта для связи</label>
                <div class="admin-input-wrap admin-input-wrap--icon">
                    <span class="admin-input-wrap__icon"><x-admin.icon name="mail" :size="18"/></span>
                    <input class="admin-input" id="settings-site-email" type="email" value="info@driveit.site">
                </div>
            </div>
        </section>

        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="clock" :size="28"/>
                <h2 class="admin-settings-group__title">Язык и время</h2>
            </div>

            <div class="admin-row-2">
                <div class="admin-field">
                    <label class="admin-field__label" for="settings-site-language">Язык сайта</label>
                    <div class="admin-select">
                        <select id="settings-site-language">
                            <option value="ru" selected>Русский</option>
                            <option value="en">English</option>
                        </select>
                        <x-admin.icon name="chevron-down" :size="18"/>
                    </div>
                </div>

                <div class="admin-field">
                    <label class="admin-field__label" for="settings-site-timezone">Часовой пояс</label>
                    <div class="admin-select">
                        <select id="settings-site-timezone">
                            <option value="msk" selected>Москва (UTC+3)</option>
                            <option value="ekb">Екатеринбург (UTC+5)</option>
                            <option value="nsk">Новосибирск (UTC+7)</option>
                        </select>
                        <x-admin.icon name="chevron-down" :size="18"/>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="admin-settings-col">
        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="image" :size="28"/>
                <h2 class="admin-settings-group__title">Оформление</h2>
            </div>

            <p class="admin-field__label admin-settings-logo-label">Логотип сайта</p>
            <img class="admin-settings-logo" src="{{ asset('images/admin/settings-logo-banner.png') }}" width="568" height="104" alt="Логотип DriveIt">

            <div class="admin-settings-logo-actions">
                <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm">
                    <x-admin.icon name="upload" :size="18"/>
                    Заменить логотип
                </button>
                <span class="admin-field__hint">SVG, PNG до 2 МБ</span>
            </div>

            <div class="admin-settings-favicon-row">
                <img class="admin-settings-favicon" src="{{ asset('images/admin/settings-favicon.png') }}" width="64" height="64" alt="">
                <div class="admin-settings-favicon-text">
                    <span class="admin-settings-favicon-title">Иконка сайта</span>
                    <span class="admin-field__hint">favicon.png</span>
                </div>
                <button type="button" class="admin-icon-btn admin-icon-btn--boxed" aria-label="Изменить иконку сайта">
                    <x-admin.icon name="pencil" :size="20"/>
                </button>
            </div>
        </section>

        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="users" :size="28"/>
                <h2 class="admin-settings-group__title">Регистрация и доступ</h2>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Разрешить регистрацию</span>
                </div>
                <x-admin.switch name="settings_registration" :checked="true" label="Разрешить регистрацию"/>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Подтверждение почты</span>
                </div>
                <x-admin.switch name="settings_email_verification" :checked="true" label="Подтверждение почты"/>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Режим обслуживания</span>
                </div>
                <x-admin.switch name="settings_maintenance" :checked="false" label="Режим обслуживания"/>
            </div>
        </section>
    </div>
</div>
