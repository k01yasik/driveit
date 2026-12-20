<div class="admin-settings-grid">
    <div class="admin-settings-col">
        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="file-check" :size="28"/>
                <h2 class="admin-settings-group__title">Публикации</h2>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="moderation-post-rule">Какие записи проверять</label>
                <div class="admin-select">
                    <select id="moderation-post-rule">
                        <option value="first" selected>Первую запись каждого автора</option>
                        <option value="all">Все записи</option>
                        <option value="none">Не проверять</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Проверять повторно после правок</span>
                </div>
                <x-admin.switch name="moderation_recheck_posts" :checked="false" label="Проверять повторно после правок"/>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Сообщать автору причину отказа</span>
                </div>
                <x-admin.switch name="moderation_reject_reason" :checked="true" label="Сообщать автору причину отказа"/>
            </div>
        </section>

        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="shield-check" :size="28"/>
                <h2 class="admin-settings-group__title">Защита от спама</h2>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Блокировать повторные сообщения</span>
                </div>
                <x-admin.switch name="moderation_block_repeats" :checked="true" label="Блокировать повторные сообщения"/>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="moderation-comment-interval">Интервал между комментариями</label>
                <div class="admin-input-wrap admin-input-wrap--unit">
                    <input class="admin-input" id="moderation-comment-interval" type="text" inputmode="numeric" value="30">
                    <span class="admin-input-wrap__unit">секунд</span>
                </div>
            </div>

            <div class="admin-field">
                <span class="admin-field__label">Стоп-слова</span>
                <div class="admin-chips">
                    <span class="admin-chip">
                        казино
                        <button type="button" aria-label="Удалить слово «казино»"><x-admin.icon name="x" :size="14"/></button>
                    </span>
                    <span class="admin-chip">
                        быстрый заработок
                        <button type="button" aria-label="Удалить слово «быстрый заработок»"><x-admin.icon name="x" :size="14"/></button>
                    </span>
                </div>
                <p class="admin-field__hint">Совпадения отправляются на проверку.</p>
            </div>
        </section>
    </div>

    <div class="admin-settings-col">
        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="message-circle" :size="28"/>
                <h2 class="admin-settings-group__title">Комментарии</h2>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="moderation-comment-rule">Какие комментарии проверять</label>
                <div class="admin-select">
                    <select id="moderation-comment-rule">
                        <option value="first3" selected>Первые 3 комментария участника</option>
                        <option value="all">Все комментарии</option>
                        <option value="links">Только со ссылками</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Проверять комментарии со ссылками</span>
                </div>
                <x-admin.switch name="moderation_check_links" :checked="true" label="Проверять комментарии со ссылками"/>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Проверять после редактирования</span>
                </div>
                <x-admin.switch name="moderation_recheck_comments" :checked="false" label="Проверять после редактирования"/>
            </div>
        </section>

        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="flag" :size="28"/>
                <h2 class="admin-settings-group__title">Жалобы</h2>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Принимать жалобы от участников</span>
                </div>
                <x-admin.switch name="moderation_accept_reports" :checked="true" label="Принимать жалобы от участников"/>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="moderation-report-action">Действие при поступлении жалоб</label>
                <div class="admin-select">
                    <select id="moderation-report-action">
                        <option value="review" selected>Отправить на проверку</option>
                        <option value="hide">Скрыть автоматически</option>
                        <option value="notify">Уведомить модератора</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="moderation-report-threshold">Порог срабатывания</label>
                <div class="admin-input-wrap admin-input-wrap--unit">
                    <input class="admin-input" id="moderation-report-threshold" type="text" inputmode="numeric" value="3">
                    <span class="admin-input-wrap__unit">жалобы</span>
                </div>
                <p class="admin-field__hint">Учитываются жалобы от разных участников.</p>
            </div>
        </section>
    </div>
</div>
