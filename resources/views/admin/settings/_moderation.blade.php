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
                    <select id="moderation-post-rule" name="moderation_post_rule">
                        <option value="first" @selected($values['moderation.post_rule'] === 'first')>Первую запись каждого автора</option>
                        <option value="all" @selected($values['moderation.post_rule'] === 'all')>Все записи</option>
                        <option value="none" @selected($values['moderation.post_rule'] === 'none')>Не проверять</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Проверять повторно после правок</span>
                </div>
                <x-admin.switch name="moderation_recheck_posts" :checked="$values['moderation.recheck_posts']" label="Проверять повторно после правок"/>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Сообщать автору причину отказа</span>
                </div>
                <x-admin.switch name="moderation_reject_reason" :checked="$values['moderation.reject_reason']" label="Сообщать автору причину отказа"/>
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
                <x-admin.switch name="moderation_block_repeats" :checked="$values['moderation.block_repeats']" label="Блокировать повторные сообщения"/>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="moderation-comment-interval">Интервал между комментариями</label>
                <div class="admin-input-wrap admin-input-wrap--unit">
                    <input class="admin-input" id="moderation-comment-interval" name="moderation_comment_interval" type="text" inputmode="numeric" value="{{ $values['moderation.comment_interval'] }}">
                    <span class="admin-input-wrap__unit">секунд</span>
                </div>
            </div>

            <div class="admin-field">
                <span class="admin-field__label">Стоп-слова</span>
                <input class="admin-input" id="moderation-stop-words" name="moderation_stop_words" type="text" value="{{ implode(', ', $values['moderation.stop_words']) }}" aria-label="Стоп-слова через запятую">
                <div class="admin-chips">
                    @foreach ($values['moderation.stop_words'] as $word)
                        <span class="admin-chip">
                            {{ $word }}
                            <form method="POST" action="{{ route('admin.settings.stop-word.delete') }}" class="admin-chip__form">
                                @csrf
                                <input type="hidden" name="word" value="{{ $word }}">
                                <button type="submit" name="stop_word" value="{{ $word }}" aria-label="Удалить слово «{{ $word }}»"><x-admin.icon name="x" :size="14"/></button>
                            </form>
                        </span>
                    @endforeach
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
                    <select id="moderation-comment-rule" name="moderation_comment_rule">
                        <option value="first3" @selected($values['moderation.comment_rule'] === 'first3')>Первые 3 комментария участника</option>
                        <option value="all" @selected($values['moderation.comment_rule'] === 'all')>Все комментарии</option>
                        <option value="links" @selected($values['moderation.comment_rule'] === 'links')>Только со ссылками</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Проверять комментарии со ссылками</span>
                </div>
                <x-admin.switch name="moderation_check_links" :checked="$values['moderation.check_links']" label="Проверять комментарии со ссылками"/>
            </div>

            <div class="admin-switch-row">
                <div class="admin-switch-row__text">
                    <span class="admin-switch-row__label">Проверять после редактирования</span>
                </div>
                <x-admin.switch name="moderation_recheck_comments" :checked="$values['moderation.recheck_comments']" label="Проверять после редактирования"/>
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
                <x-admin.switch name="moderation_accept_reports" :checked="$values['moderation.accept_reports']" label="Принимать жалобы от участников"/>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="moderation-report-action">Действие при поступлении жалоб</label>
                <div class="admin-select">
                    <select id="moderation-report-action" name="moderation_report_action">
                        <option value="review" @selected($values['moderation.report_action'] === 'review')>Отправить на проверку</option>
                        <option value="hide" @selected($values['moderation.report_action'] === 'hide')>Скрыть автоматически</option>
                        <option value="notify" @selected($values['moderation.report_action'] === 'notify')>Уведомить модератора</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="moderation-report-threshold">Порог срабатывания</label>
                <div class="admin-input-wrap admin-input-wrap--unit">
                    <input class="admin-input" id="moderation-report-threshold" name="moderation_report_threshold" type="text" inputmode="numeric" value="{{ $values['moderation.report_threshold'] }}">
                    <span class="admin-input-wrap__unit">жалобы</span>
                </div>
                <p class="admin-field__hint">Учитываются жалобы от разных участников.</p>
            </div>
        </section>
    </div>
</div>
