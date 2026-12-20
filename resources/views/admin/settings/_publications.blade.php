<div class="admin-settings-grid">
    <div class="admin-settings-col">
        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="users" :size="28"/>
                <h2 class="admin-settings-group__title">Права авторов</h2>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="publications-publisher">Кто может публиковать</label>
                <div class="admin-select">
                    <select id="publications-publisher">
                        <option value="verified" selected>Участники с подтверждённой почтой</option>
                        <option value="all">Все зарегистрированные участники</option>
                        <option value="admins">Только администраторы</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Редактировать свои записи</span>
                </div>
                <x-admin.switch name="publications_edit_own" :checked="true" label="Редактировать свои записи"/>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Снимать свои записи с публикации</span>
                </div>
                <x-admin.switch name="publications_unpublish_own" :checked="true" label="Снимать свои записи с публикации"/>
            </div>
        </section>

        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="calendar" :size="28"/>
                <h2 class="admin-settings-group__title">Планирование</h2>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Отложенная публикация</span>
                    <p class="admin-switch-row__hint">Автор выбирает дату и время выхода записи.</p>
                </div>
                <x-admin.switch name="publications_scheduled" :checked="true" label="Отложенная публикация"/>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="publications-timezone">Часовой пояс</label>
                <div class="admin-select admin-select--lead">
                    <span class="admin-select__lead"><x-admin.icon name="clock" :size="18"/></span>
                    <select id="publications-timezone">
                        <option value="msk" selected>Москва (UTC+3)</option>
                        <option value="ekb">Екатеринбург (UTC+5)</option>
                        <option value="nsk">Новосибирск (UTC+7)</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="publications-default-state">Публиковать по умолчанию</label>
                <div class="admin-select">
                    <select id="publications-default-state">
                        <option value="now" selected>Сразу</option>
                        <option value="scheduled">По расписанию</option>
                        <option value="draft">В черновик</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>
        </section>
    </div>

    <div class="admin-settings-col">
        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="file-text" :size="28"/>
                <h2 class="admin-settings-group__title">Требования к записи</h2>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="publications-title-max">Максимальная длина заголовка</label>
                <div class="admin-input-wrap admin-input-wrap--unit">
                    <input class="admin-input" id="publications-title-max" type="text" inputmode="numeric" value="120">
                    <span class="admin-input-wrap__unit">символов</span>
                </div>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="publications-text-min">Минимальная длина текста</label>
                <div class="admin-input-wrap admin-input-wrap--unit">
                    <input class="admin-input" id="publications-text-min" type="text" inputmode="numeric" value="100">
                    <span class="admin-input-wrap__unit">символов</span>
                </div>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Обязательная обложка</span>
                </div>
                <x-admin.switch name="publications_cover_required" :checked="false" label="Обязательная обложка"/>
            </div>
        </section>

        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="image" :size="28"/>
                <h2 class="admin-settings-group__title">Изображения</h2>
            </div>

            <div class="admin-row-2">
                <div class="admin-field">
                    <label class="admin-field__label" for="publications-photos-limit">Фото в записи</label>
                    <input class="admin-input" id="publications-photos-limit" type="number" min="1" max="50" value="20">
                </div>

                <div class="admin-field">
                    <label class="admin-field__label" for="publications-file-size">Размер файла</label>
                    <div class="admin-input-wrap admin-input-wrap--unit">
                        <input class="admin-input" id="publications-file-size" type="text" inputmode="numeric" value="10">
                        <span class="admin-input-wrap__unit">МБ</span>
                    </div>
                </div>
            </div>

            <div class="admin-field">
                <span class="admin-field__label">Допустимые форматы</span>
                <div class="admin-check-row">
                    <label class="admin-check-label">
                        <input type="checkbox" class="admin-check" name="publications_formats[]" value="jpeg" checked>
                        JPEG
                    </label>
                    <label class="admin-check-label">
                        <input type="checkbox" class="admin-check" name="publications_formats[]" value="png" checked>
                        PNG
                    </label>
                    <label class="admin-check-label">
                        <input type="checkbox" class="admin-check" name="publications_formats[]" value="webp" checked>
                        WebP
                    </label>
                </div>
            </div>

            <div class="admin-divider admin-settings-divider"></div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Сжимать при загрузке</span>
                    <p class="admin-switch-row__hint">Уменьшает размер файлов.</p>
                </div>
                <x-admin.switch name="publications_compress" :checked="true" label="Сжимать при загрузке"/>
            </div>
        </section>
    </div>
</div>
