<div class="admin-settings-grid">
    <div class="admin-settings-col">
        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="users" :size="28"/>
                <h2 class="admin-settings-group__title">Для участников</h2>
            </div>

            <table class="admin-matrix">
                <thead>
                    <tr>
                        <th scope="col">Событие</th>
                        <th scope="col" class="admin-matrix__center">На сайте</th>
                        <th scope="col" class="admin-matrix__center">По почте</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Комментарий к записи</td>
                        <td class="admin-matrix__center"><input type="checkbox" class="admin-check" name="notifications_member_comment_site" aria-label="Комментарий к записи — на сайте" @checked($values['notifications.member_comment_site'])></td>
                        <td class="admin-matrix__center"><input type="checkbox" class="admin-check" name="notifications_member_comment_mail" aria-label="Комментарий к записи — по почте" @checked($values['notifications.member_comment_mail'])></td>
                    </tr>
                    <tr>
                        <td>Ответ на комментарий</td>
                        <td class="admin-matrix__center"><input type="checkbox" class="admin-check" name="notifications_member_reply_site" aria-label="Ответ на комментарий — на сайте" @checked($values['notifications.member_reply_site'])></td>
                        <td class="admin-matrix__center"><input type="checkbox" class="admin-check" name="notifications_member_reply_mail" aria-label="Ответ на комментарий — по почте" @checked($values['notifications.member_reply_mail'])></td>
                    </tr>
                    <tr>
                        <td>Упоминание в записи</td>
                        <td class="admin-matrix__center"><input type="checkbox" class="admin-check" name="notifications_member_mention_site" aria-label="Упоминание в записи — на сайте" @checked($values['notifications.member_mention_site'])></td>
                        <td class="admin-matrix__center"><input type="checkbox" class="admin-check" name="notifications_member_mention_mail" aria-label="Упоминание в записи — по почте" @checked($values['notifications.member_mention_mail'])></td>
                    </tr>
                    <tr>
                        <td>Новый подписчик</td>
                        <td class="admin-matrix__center"><input type="checkbox" class="admin-check" name="notifications_member_subscriber_site" aria-label="Новый подписчик — на сайте" @checked($values['notifications.member_subscriber_site'])></td>
                        <td class="admin-matrix__center"><input type="checkbox" class="admin-check" name="notifications_member_subscriber_mail" aria-label="Новый подписчик — по почте" @checked($values['notifications.member_subscriber_mail'])></td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>

    <div class="admin-settings-col">
        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="shield-check" :size="28"/>
                <h2 class="admin-settings-group__title">Для модераторов</h2>
            </div>

            <table class="admin-matrix">
                <thead>
                    <tr>
                        <th scope="col">Событие</th>
                        <th scope="col" class="admin-matrix__center">На сайте</th>
                        <th scope="col" class="admin-matrix__center">По почте</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Новая жалоба</td>
                        <td class="admin-matrix__center"><input type="checkbox" class="admin-check" name="notifications_moderator_report_site" aria-label="Новая жалоба — на сайте" @checked($values['notifications.moderator_report_site'])></td>
                        <td class="admin-matrix__center"><input type="checkbox" class="admin-check" name="notifications_moderator_report_mail" aria-label="Новая жалоба — по почте" @checked($values['notifications.moderator_report_mail'])></td>
                    </tr>
                    <tr>
                        <td>Запись на проверке</td>
                        <td class="admin-matrix__center"><input type="checkbox" class="admin-check" name="notifications_moderator_post_review_site" aria-label="Запись на проверке — на сайте" @checked($values['notifications.moderator_post_review_site'])></td>
                        <td class="admin-matrix__center"><input type="checkbox" class="admin-check" name="notifications_moderator_post_review_mail" aria-label="Запись на проверке — по почте" @checked($values['notifications.moderator_post_review_mail'])></td>
                    </tr>
                    <tr>
                        <td>Комментарий на проверке</td>
                        <td class="admin-matrix__center"><input type="checkbox" class="admin-check" name="notifications_moderator_comment_review_site" aria-label="Комментарий на проверке — на сайте" @checked($values['notifications.moderator_comment_review_site'])></td>
                        <td class="admin-matrix__center"><input type="checkbox" class="admin-check" name="notifications_moderator_comment_review_mail" aria-label="Комментарий на проверке — по почте" @checked($values['notifications.moderator_comment_review_mail'])></td>
                    </tr>
                    <tr>
                        <td>Подозрение на спам</td>
                        <td class="admin-matrix__center"><input type="checkbox" class="admin-check" name="notifications_moderator_spam_site" aria-label="Подозрение на спам — на сайте" @checked($values['notifications.moderator_spam_site'])></td>
                        <td class="admin-matrix__center"><input type="checkbox" class="admin-check" name="notifications_moderator_spam_mail" aria-label="Подозрение на спам — по почте" @checked($values['notifications.moderator_spam_mail'])></td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>
</div>

<div class="admin-divider"></div>

<div class="admin-settings-grid">
    <div class="admin-settings-col">
        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="clock" :size="28"/>
                <h2 class="admin-settings-group__title">Письма участникам</h2>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="notifications-frequency">Частота отправки</label>
                <div class="admin-select">
                    <select id="notifications-frequency" name="notifications_frequency">
                        <option value="daily" @selected($values['notifications.frequency'] === 'daily')>Ежедневная сводка</option>
                        <option value="weekly" @selected($values['notifications.frequency'] === 'weekly')>Еженедельная сводка</option>
                        <option value="instant" @selected($values['notifications.frequency'] === 'instant')>Сразу</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-row-2 admin-settings-row-2">
                <div class="admin-field">
                    <label class="admin-field__label" for="notifications-send-time">Время отправки</label>
                    <div class="admin-input-wrap admin-input-wrap--icon">
                        <span class="admin-input-wrap__icon"><x-admin.icon name="clock" :size="18"/></span>
                        <input class="admin-input" id="notifications-send-time" name="notifications_send_time" type="text" value="{{ $values['notifications.send_time'] }}">
                    </div>
                </div>

                <div class="admin-field">
                    <label class="admin-field__label" for="notifications-timezone">Часовой пояс</label>
                    <div class="admin-select">
                        <select id="notifications-timezone" name="notifications_timezone">
                            <option value="msk" @selected($values['notifications.timezone'] === 'msk')>Москва (UTC+3)</option>
                            <option value="ekb" @selected($values['notifications.timezone'] === 'ekb')>Екатеринбург (UTC+5)</option>
                            <option value="nsk" @selected($values['notifications.timezone'] === 'nsk')>Новосибирск (UTC+7)</option>
                        </select>
                        <x-admin.icon name="chevron-down" :size="18"/>
                    </div>
                </div>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Разрешить менять настройки</span>
                    <p class="admin-switch-row__hint">Участники смогут выбрать каналы в профиле.</p>
                </div>
                <x-admin.switch name="notifications_member_preferences" :checked="$values['notifications.member_preferences']" label="Разрешить менять настройки"/>
            </div>
        </section>
    </div>

    <div class="admin-settings-col">
        <section class="admin-settings-group">
            <div class="admin-settings-group__head">
                <x-admin.icon name="mail" :size="28"/>
                <h2 class="admin-settings-group__title">Отправитель</h2>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="notifications-sender-name">Имя отправителя</label>
                <input class="admin-input" id="notifications-sender-name" name="notifications_sender_name" type="text" value="{{ $values['notifications.sender_name'] }}">
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="notifications-sender-email">Адрес отправителя</label>
                <input class="admin-input" id="notifications-sender-email" name="notifications_sender_email" type="email" value="{{ $values['notifications.sender_email'] }}">
            </div>

            <form method="POST" action="{{ route('admin.settings.test-mail') }}" class="admin-settings-actions">
                @csrf
                <label class="admin-field__label" for="notifications-test-email">Тестовый адрес</label>
                <input class="admin-input" id="notifications-test-email" name="test_email" type="email" value="{{ old('test_email', $values['general.contact_email'] ?? '') }}" required>
                <button type="submit" class="admin-btn admin-btn--ghost">
                    <x-admin.icon name="send" :size="18"/>
                    Отправить тестовое письмо
                </button>
            </form>
        </section>
    </div>
</div>
