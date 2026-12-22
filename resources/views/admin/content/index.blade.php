@extends('layouts.admin')

@section('admin-title', 'Оформление сайта')

@section('content')
    <section class="admin-card admin-content-card">
        <form method="POST" action="{{ route('admin.content.settings') }}" class="admin-form">
            @csrf
            <h2 class="admin-panel__title">Главный баннер</h2>
            <input type="hidden" name="banner_enabled" value="0">
            <label><input type="checkbox" name="banner_enabled" value="1" @checked($values['site.banner_enabled'] ?? true)> Показывать баннер</label>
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
                    <label class="admin-field__label" for="banner-btn-url">Ссылка кнопки (пусто — создать пост)</label>
                    <input class="admin-input" id="banner-btn-url" name="banner_button_url" value="{{ old('banner_button_url', $values['site.banner_button_url'] ?? '') }}">
                </div>
            </div>
            <div class="admin-field">
                <label class="admin-field__label" for="banner-image">Изображение (путь)</label>
                <input class="admin-input" id="banner-image" name="banner_image" value="{{ old('banner_image', $values['site.banner_image'] ?? '') }}">
            </div>

            <h2 class="admin-panel__title">Контакты</h2>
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

            <h2 class="admin-panel__title">Подвал</h2>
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
            <button type="submit" class="admin-btn admin-btn--primary">Сохранить оформление</button>
        </form>
    </section>

    <section class="admin-card admin-content-card">
        <h2 class="admin-panel__title">Навигация</h2>
        <form method="POST" action="{{ route('admin.content.navigation.store') }}" class="admin-form admin-form--inline">
            @csrf
            <input class="admin-input" name="label" placeholder="Название" required>
            <input class="admin-input" name="url" placeholder="/url" required>
            <select class="admin-input" name="icon">
                <option value="home">home</option>
                <option value="car">car</option>
                <option value="pin">pin</option>
                <option value="posts">posts</option>
            </select>
            <input class="admin-input" name="sort_order" type="number" value="0">
            <input type="hidden" name="is_visible" value="0">
            <label><input type="checkbox" name="is_visible" value="1" checked> видно</label>
            <button type="submit" class="admin-btn admin-btn--secondary">Добавить</button>
        </form>
        @foreach ($navigation as $item)
            <div class="admin-row-2" style="align-items:end; margin-top:8px;">
                <form method="POST" action="{{ route('admin.content.navigation.update', $item) }}" class="admin-form admin-form--inline">
                    @csrf @method('PUT')
                    <input class="admin-input" name="label" value="{{ $item->label }}" required>
                    <input class="admin-input" name="url" value="{{ $item->url }}" required>
                    <select class="admin-input" name="icon">
                        @foreach (['home', 'car', 'pin', 'posts'] as $icon)
                            <option value="{{ $icon }}" @selected($item->icon === $icon)>{{ $icon }}</option>
                        @endforeach
                    </select>
                    <input class="admin-input" name="sort_order" type="number" value="{{ $item->sort_order }}">
                    <input type="hidden" name="is_visible" value="0">
                    <label><input type="checkbox" name="is_visible" value="1" @checked($item->is_visible)> видно</label>
                    <button type="submit" class="admin-btn admin-btn--secondary admin-btn--sm">Сохранить</button>
                </form>
                <form method="POST" action="{{ route('admin.content.navigation.destroy', $item) }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="admin-btn admin-btn--sm">Удалить</button>
                </form>
            </div>
        @endforeach
    </section>

    <section class="admin-card admin-content-card">
        <h2 class="admin-panel__title">Социальные сети</h2>
        <form method="POST" action="{{ route('admin.content.social.store') }}" class="admin-form admin-form--inline">
            @csrf
            <input class="admin-input" name="name" placeholder="Название" required>
            <input class="admin-input" name="url" type="url" placeholder="https://..." required>
            <select class="admin-input" name="icon">
                <option value="telegram">telegram</option>
                <option value="vk">vk</option>
                <option value="youtube">youtube</option>
            </select>
            <input class="admin-input" name="sort_order" type="number" value="0">
            <input type="hidden" name="is_visible" value="0">
            <label><input type="checkbox" name="is_visible" value="1" checked> видно</label>
            <button type="submit" class="admin-btn admin-btn--secondary">Добавить</button>
        </form>
        @foreach ($socials as $social)
            <div class="admin-row-2" style="align-items:end; margin-top:8px;">
                <form method="POST" action="{{ route('admin.content.social.update', $social) }}" class="admin-form admin-form--inline">
                    @csrf @method('PUT')
                    <input class="admin-input" name="name" value="{{ $social->name }}" required>
                    <input class="admin-input" name="url" type="url" value="{{ $social->url }}" required>
                    <select class="admin-input" name="icon">
                        @foreach (['telegram', 'vk', 'youtube'] as $icon)
                            <option value="{{ $icon }}" @selected($social->icon === $icon)>{{ $icon }}</option>
                        @endforeach
                    </select>
                    <input class="admin-input" name="sort_order" type="number" value="{{ $social->sort_order }}">
                    <input type="hidden" name="is_visible" value="0">
                    <label><input type="checkbox" name="is_visible" value="1" @checked($social->is_visible)> видно</label>
                    <button type="submit" class="admin-btn admin-btn--secondary admin-btn--sm">Сохранить</button>
                </form>
                <form method="POST" action="{{ route('admin.content.social.destroy', $social) }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="admin-btn admin-btn--sm">Удалить</button>
                </form>
            </div>
        @endforeach
    </section>
@endsection
