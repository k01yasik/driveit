@extends('layouts.admin')

@section('admin-title', 'Оформление сайта')

@section('content')
    <section class="admin-card admin-appearance">
        <form method="POST" action="{{ route('admin.content.settings') }}" class="admin-form admin-appearance__settings" data-dirty-guard>
            @csrf
            <section class="admin-appearance__section" aria-labelledby="appearance-banner">
                <div class="admin-appearance__heading">
                    <x-admin.icon name="image" :size="24"/>
                    <div><h2 class="admin-panel__title" id="appearance-banner">Главный баннер</h2>
                    <p class="admin-field__hint">Первый экран главной страницы: заголовок, изображение и кнопка.</p></div>
                </div>
                <input type="hidden" name="banner_enabled" value="0">
                <label class="admin-appearance__check"><input class="admin-check" type="checkbox" name="banner_enabled" value="1" @checked(old('banner_enabled', $values['site.banner_enabled'] ?? true))> Показывать баннер</label>
                <div class="admin-field">
                    <label class="admin-field__label" for="banner-title">Заголовок</label>
                    <input class="admin-input" id="banner-title" name="banner_title" value="{{ old('banner_title', $values['site.banner_title'] ?? '') }}">
                </div>
                <div class="admin-field">
                    <label class="admin-field__label" for="banner-subtitle">Подзаголовок</label>
                    <textarea class="admin-textarea" id="banner-subtitle" name="banner_subtitle" rows="2">{{ old('banner_subtitle', $values['site.banner_subtitle'] ?? '') }}</textarea>
                </div>
                <div class="admin-row-2">
                    <div class="admin-field">
                        <label class="admin-field__label" for="banner-btn-text">Текст кнопки</label>
                        <input class="admin-input" id="banner-btn-text" name="banner_button_text" value="{{ old('banner_button_text', $values['site.banner_button_text'] ?? '') }}">
                    </div>
                    <div class="admin-field">
                        <label class="admin-field__label" for="banner-btn-url">Ссылка кнопки</label>
                        <input class="admin-input" aria-describedby="banner-url-hint" id="banner-btn-url" name="banner_button_url" value="{{ old('banner_button_url', $values['site.banner_button_url'] ?? '') }}">
                        <span class="admin-field__hint" id="banner-url-hint">Оставьте пустым, чтобы кнопка открывала создание поста.</span>
                    </div>
                </div>
                <div class="admin-field">
                    <label class="admin-field__label" for="banner-image">Изображение</label>
                    <div class="admin-media-picker" data-media-picker>
                        <img class="admin-media-picker__preview" data-media-picker-preview
                             src="{{ $bannerImageUrl }}" alt="Превью изображения баннера"
                             width="240" height="135" @if ($bannerImageUrl === '') hidden @endif>
                        <div class="admin-media-picker__controls">
                            <select class="admin-input" id="banner-image" name="banner_image" data-media-picker-select>
                                <option value="" data-url="">— без изображения —</option>
                                @foreach ($bannerImages as $image)
                                    <option value="{{ $image['value'] }}" data-url="{{ $image['url'] }}" @selected(old('banner_image', $values['site.banner_image'] ?? '') === $image['value'])>{{ $image['label'] }}</option>
                                @endforeach
                            </select>
                            <span class="admin-field__hint">
                                Рекомендуемый размер — 1536×864 (16:9). Новый файл загружается в
                                <a href="{{ route('admin.media') }}">«Медиафайлы»</a>.
                            </span>
                        </div>
                    </div>
                </div>

            </section>
            <section class="admin-appearance__section" aria-labelledby="appearance-contacts">
                <div class="admin-appearance__heading">
                    <x-admin.icon name="mail" :size="24"/>
                    <div><h2 class="admin-panel__title" id="appearance-contacts">Контакты</h2>
                    <p class="admin-field__hint">Контактные данные для посетителей сайта.</p></div>
                </div>
                <div class="admin-row-2">
                    <div class="admin-field">
                        <label class="admin-field__label" for="contact-email">Email</label>
                        <input class="admin-input" id="contact-email" name="contact_email" type="email" value="{{ old('contact_email', $values['site.contact_email'] ?? '') }}">
                    </div>
                    <div class="admin-field">
                        <label class="admin-field__label" for="contact-phone">Телефон</label>
                        <input class="admin-input" id="contact-phone" name="contact_phone" value="{{ old('contact_phone', $values['site.contact_phone'] ?? '') }}">
                    </div>
                </div>
                <div class="admin-field">
                    <label class="admin-field__label" for="contact-address">Адрес</label>
                    <input class="admin-input" id="contact-address" name="contact_address" value="{{ old('contact_address', $values['site.contact_address'] ?? '') }}">
                </div>

            </section>
            <section class="admin-appearance__section" aria-labelledby="appearance-footer">
                <div class="admin-appearance__heading">
                    <x-admin.icon name="globe" :size="24"/>
                    <div><h2 class="admin-panel__title" id="appearance-footer">Подвал</h2>
                    <p class="admin-field__hint">Тексты в нижней части сайта.</p></div>
                </div>
                <div class="admin-row-2">
                    <div class="admin-field">
                        <label class="admin-field__label" for="footer-tagline">Слоган</label>
                        <input class="admin-input" id="footer-tagline" name="footer_tagline" value="{{ old('footer_tagline', $values['site.footer_tagline'] ?? '') }}">
                    </div>
                    <div class="admin-field">
                        <label class="admin-field__label" for="footer-copyright">Копирайт</label>
                        <input class="admin-input" id="footer-copyright" name="footer_copyright" value="{{ old('footer_copyright', $values['site.footer_copyright'] ?? '') }}">
                    </div>
                </div>
                <div class="admin-field">
                    <label class="admin-field__label" for="footer-note">Дополнительный текст</label>
                    <textarea class="admin-textarea" id="footer-note" name="footer_note" rows="2">{{ old('footer_note', $values['site.footer_note'] ?? '') }}</textarea>
                </div>
            </section>
            <div class="admin-appearance__footer">
                <span class="admin-field__hint">Баннер, контакты и подвал сохраняются вместе.</span>
                <span class="admin-dirty-hint" data-dirty-hint hidden>Есть несохранённые изменения</span>
                <button type="submit" class="admin-btn admin-btn--primary">Сохранить оформление</button>
            </div>
        </form>
    </section>

    <section class="admin-card admin-appearance" aria-labelledby="appearance-navigation">
        <div class="admin-appearance__heading admin-appearance__heading--padded">
            <x-admin.icon name="link" :size="24"/>
            <div><h2 class="admin-panel__title" id="appearance-navigation">Навигация</h2>
            <p class="admin-field__hint">Меньшее значение порядка отображается первым. Каждая строка сохраняется отдельно.</p></div>
        </div>
        <div class="admin-appearance__entry admin-appearance__entry--new">
            <h3 class="admin-appearance__entry-title">Новый пункт меню</h3>
            <form method="POST" action="{{ route('admin.content.navigation.store') }}" class="admin-appearance__link-form">
                @csrf
                <label class="admin-field"><span class="admin-field__label">Название</span>
                    <input class="admin-input" name="label" type="text" required maxlength="100" value="">
                </label>
                <label class="admin-field"><span class="admin-field__label">Ссылка</span>
                    <input class="admin-input" name="url" type="text" required maxlength="255" value="">
                </label>
                <label class="admin-field"><span class="admin-field__label">Иконка</span>
                    <select class="admin-input" name="icon">
                        <option value="home">Главная</option>
                        <option value="car">Автомобиль</option>
                        <option value="pin">Метка</option>
                        <option value="posts">Публикации</option>
                    </select>
                </label>
                <label class="admin-field"><span class="admin-field__label">Порядок</span>
                    <input class="admin-input" name="sort_order" type="number" min="0" max="10000" value="0">
                </label>
                <input type="hidden" name="is_visible" value="0">
                <label class="admin-appearance__check"><input class="admin-check" type="checkbox" name="is_visible" value="1" checked> Показывать</label>
                <button type="submit" class="admin-btn admin-btn--secondary">Добавить</button>
            </form>
        </div>
        @forelse ($navigation as $item)
        <div class="admin-appearance__entry">
            <form method="POST" action="{{ route('admin.content.navigation.update', $item) }}" class="admin-appearance__link-form">
                @csrf @method('PUT')
                <label class="admin-field"><span class="admin-field__label">Название</span>
                    <input class="admin-input" name="label" type="text" required maxlength="100" value="{{ $item->label }}">
                </label>
                <label class="admin-field"><span class="admin-field__label">Ссылка</span>
                    <input class="admin-input" name="url" type="text" required maxlength="255" value="{{ $item->url }}">
                </label>
                <label class="admin-field"><span class="admin-field__label">Иконка</span>
                    <select class="admin-input" name="icon">
                        <option value="home" @selected($item->icon === 'home')>Главная</option>
                        <option value="car" @selected($item->icon === 'car')>Автомобиль</option>
                        <option value="pin" @selected($item->icon === 'pin')>Метка</option>
                        <option value="posts" @selected($item->icon === 'posts')>Публикации</option>
                        <option value="calculator" @selected($item->icon === 'calculator')>Калькулятор</option>
                    </select>
                </label>
                <label class="admin-field"><span class="admin-field__label">Порядок</span>
                    <input class="admin-input" name="sort_order" type="number" min="0" max="10000" value="{{ $item->sort_order }}">
                </label>
                <input type="hidden" name="is_visible" value="0">
                <label class="admin-appearance__check"><input class="admin-check" type="checkbox" name="is_visible" value="1" @checked($item->is_visible)> Показывать</label>
                <button type="submit" class="admin-btn admin-btn--secondary">Сохранить</button>
            </form>
            <form method="POST" action="{{ route('admin.content.navigation.destroy', $item) }}" class="admin-appearance__delete">
                @csrf @method('DELETE')
                <button type="submit" class="admin-btn admin-btn--sm" aria-label="Удалить: {{ $item->label }}">Удалить</button>
            </form>
        </div>
        @empty
            <p class="admin-appearance__empty">Пунктов меню пока нет. Заполните форму выше, чтобы добавить первый.</p>
        @endforelse
    </section>

    <section class="admin-card admin-appearance" aria-labelledby="appearance-social">
        <div class="admin-appearance__heading admin-appearance__heading--padded">
            <x-admin.icon name="users" :size="24"/>
            <div><h2 class="admin-panel__title" id="appearance-social">Социальные сети</h2>
            <p class="admin-field__hint">Меньшее значение порядка отображается первым. Каждая строка сохраняется отдельно.</p></div>
        </div>
        <div class="admin-appearance__entry admin-appearance__entry--new">
            <h3 class="admin-appearance__entry-title">Новая социальная сеть</h3>
            <form method="POST" action="{{ route('admin.content.social.store') }}" class="admin-appearance__link-form">
                @csrf
                <label class="admin-field"><span class="admin-field__label">Название</span>
                    <input class="admin-input" name="name" type="text" required maxlength="100" value="">
                </label>
                <label class="admin-field"><span class="admin-field__label">Ссылка</span>
                    <input class="admin-input" name="url" type="url" required maxlength="255" value="">
                </label>
                <label class="admin-field"><span class="admin-field__label">Иконка</span>
                    <select class="admin-input" name="icon">
                        <option value="telegram">Telegram</option>
                        <option value="vk">ВКонтакте</option>
                        <option value="youtube">YouTube</option>
                    </select>
                </label>
                <label class="admin-field"><span class="admin-field__label">Порядок</span>
                    <input class="admin-input" name="sort_order" type="number" min="0" max="10000" value="0">
                </label>
                <input type="hidden" name="is_visible" value="0">
                <label class="admin-appearance__check"><input class="admin-check" type="checkbox" name="is_visible" value="1" checked> Показывать</label>
                <button type="submit" class="admin-btn admin-btn--secondary">Добавить</button>
            </form>
        </div>
        @forelse ($socials as $social)
        <div class="admin-appearance__entry">
            <form method="POST" action="{{ route('admin.content.social.update', $social) }}" class="admin-appearance__link-form">
                @csrf @method('PUT')
                <label class="admin-field"><span class="admin-field__label">Название</span>
                    <input class="admin-input" name="name" type="text" required maxlength="100" value="{{ $social->name }}">
                </label>
                <label class="admin-field"><span class="admin-field__label">Ссылка</span>
                    <input class="admin-input" name="url" type="url" required maxlength="255" value="{{ $social->url }}">
                </label>
                <label class="admin-field"><span class="admin-field__label">Иконка</span>
                    <select class="admin-input" name="icon">
                        <option value="telegram" @selected($social->icon === 'telegram')>Telegram</option>
                        <option value="vk" @selected($social->icon === 'vk')>ВКонтакте</option>
                        <option value="youtube" @selected($social->icon === 'youtube')>YouTube</option>
                    </select>
                </label>
                <label class="admin-field"><span class="admin-field__label">Порядок</span>
                    <input class="admin-input" name="sort_order" type="number" min="0" max="10000" value="{{ $social->sort_order }}">
                </label>
                <input type="hidden" name="is_visible" value="0">
                <label class="admin-appearance__check"><input class="admin-check" type="checkbox" name="is_visible" value="1" @checked($social->is_visible)> Показывать</label>
                <button type="submit" class="admin-btn admin-btn--secondary">Сохранить</button>
            </form>
            <form method="POST" action="{{ route('admin.content.social.destroy', $social) }}" class="admin-appearance__delete">
                @csrf @method('DELETE')
                <button type="submit" class="admin-btn admin-btn--sm" aria-label="Удалить: {{ $social->name }}">Удалить</button>
            </form>
        </div>
        @empty
            <p class="admin-appearance__empty">Социальные сети пока не добавлены. Заполните форму выше, чтобы добавить первый.</p>
        @endforelse
    </section>

@endsection
