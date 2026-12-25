@extends('layouts.admin')
@section('admin-title', 'Страницы')

@push('admin-styles')
    <link rel="stylesheet" href="{{ asset('css/admin-pages.css') }}">
@endpush

@section('admin-actions')
    <button class="admin-btn admin-btn--primary" data-editor="new">
        <x-admin.icon name="plus"/> Новая страница
    </button>
@endsection

@section('content')
    <section class="admin-card page-list" aria-label="Страницы сайта">
        @php $published = $pages->where('is_published', true)->count(); @endphp
        <div class="admin-tabs">
            <button class="admin-tabs__item is-active" data-filter="all" aria-pressed="true">Все <span class="admin-tabs__count">{{ $pages->count() }}</span></button>
            <button class="admin-tabs__item" data-filter="live" aria-pressed="false">Опубликованные <span class="admin-tabs__count">{{ $published }}</span></button>
            <button class="admin-tabs__item" data-filter="draft" aria-pressed="false">Черновики <span class="admin-tabs__count">{{ $pages->count() - $published }}</span></button>
        </div>
        <table class="admin-table">
            <thead>
                <tr><th scope="col">Страница</th><th scope="col">Статус</th><th scope="col">Действия</th></tr>
            </thead>
            <tbody>
                @foreach ($pages as $page)
                    <tr data-status="{{ $page->is_published ? 'live' : 'draft' }}">
                        <td>
                            <div class="page-name">
                                <x-admin.icon name="file-text" :size="22"/>
                                <div>
                                    <strong>{{ $page->title }}</strong>
                                    @if ($page->is_published)
                                        <a href="{{ route('pages.show', $page->slug) }}">/pages/{{ $page->slug }} <x-admin.icon name="external" :size="14"/></a>
                                    @else
                                        <span>/pages/{{ $page->slug }}</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td><span class="admin-badge {{ $page->is_published ? 'admin-badge--success' : 'admin-badge--neutral' }}">{{ $page->is_published ? 'Опубликована' : 'Черновик' }}</span></td>
                        <td>
                            <button class="admin-btn admin-btn--secondary admin-btn--sm" data-editor="{{ $page->id }}" aria-label="Редактировать {{ $page->title }}">
                                <x-admin.icon name="pencil" :size="18"/> <span>Редактировать</span>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p role="status" @if ($pages->isNotEmpty()) hidden @endif>Страниц пока нет</p>
    </section>

    @foreach ($pages->toBase()->prepend(null) as $page)
        @php
            $key = $page?->id ?? 'new';
            $retry = $errors->any() && old('editor') === (string) $key;
        @endphp
        <dialog class="page-editor" id="editor-{{ $key }}" aria-labelledby="heading-{{ $key }}" @if ($retry) data-retry @endif>
            <header>
                <h2 id="heading-{{ $key }}">{{ $page ? 'Редактирование страницы' : 'Новая страница' }}</h2>
                <form method="dialog"><button aria-label="Закрыть">×</button></form>
            </header>
            <form method="POST" action="{{ $page ? route('admin.pages.update', $page) : route('admin.pages.store') }}" class="page-fields">
                @csrf
                @if ($page)
                    @method('PUT')
                @endif
                <input type="hidden" name="editor" value="{{ $key }}">
                @if ($retry)
                    <div role="alert">{{ $errors->first() }}</div>
                @endif
                <label class="admin-field">Заголовок
                    <input class="admin-input" name="title" value="{{ $retry ? old('title') : $page?->title }}" maxlength="255" required autofocus>
                </label>
                <label class="admin-field">Адрес после /pages/
                    <input class="admin-input" name="slug" value="{{ $retry ? old('slug') : $page?->slug }}" maxlength="191" pattern="[a-z0-9\-]+" title="Строчные латинские буквы, цифры и дефис" required>
                </label>
                <label class="admin-field">Текст (HTML)
                    <textarea class="admin-textarea" name="body" rows="6" maxlength="200000">{{ $retry ? old('body') : $page?->body }}</textarea>
                </label>
                <details @if ($errors->hasAny(['meta_title', 'meta_description'])) open @endif>
                    <summary>Настройки SEO</summary>
                    <label class="admin-field">Заголовок для поиска
                        <input class="admin-input" name="meta_title" maxlength="255" value="{{ $retry ? old('meta_title') : $page?->meta_title }}">
                    </label>
                    <label class="admin-field">Описание для поиска
                        <textarea class="admin-textarea" name="meta_description" rows="2" maxlength="500">{{ $retry ? old('meta_description') : $page?->meta_description }}</textarea>
                    </label>
                </details>
                <input type="hidden" name="is_published" value="0">
                <label class="admin-check-label"><input class="admin-check" type="checkbox" name="is_published" value="1" @checked($retry ? old('is_published') : ($page?->is_published ?? true))> Опубликована</label>
                <footer>
                    @if ($page)
                        <button class="admin-btn" form="delete-{{ $key }}">Удалить</button>
                    @endif
                    <button class="admin-btn admin-btn--primary">{{ $page ? 'Сохранить' : 'Добавить страницу' }}</button>
                </footer>
            </form>
            @if ($page)
                <form id="delete-{{ $key }}" method="POST" action="{{ route('admin.pages.destroy', $page) }}" onsubmit="return confirm('Удалить страницу без возможности восстановления?')">
                    @csrf @method('DELETE')
                </form>
            @endif
        </dialog>
    @endforeach
@endsection

@push('admin-scripts')
<script>
    document.querySelectorAll('[data-editor]').forEach(button => {
        button.onclick = () => document.getElementById('editor-' + button.dataset.editor).showModal();
    });
    document.querySelector('.page-editor[data-retry]')?.showModal();

    const filters = document.querySelectorAll('.page-list [data-filter]');
    filters.forEach(button => {
        button.onclick = () => {
            filters.forEach(item => {
                item.classList.toggle('is-active', item === button);
                item.setAttribute('aria-pressed', item === button);
            });
            const filter = button.dataset.filter;
            document.querySelectorAll('.page-list [data-status]').forEach(row => {
                row.hidden = filter !== 'all' && row.dataset.status !== filter;
            });
            const message = document.querySelector('.page-list [role="status"]');
            message.hidden = !!document.querySelector('.page-list [data-status]:not([hidden])');
            message.textContent = {all: 'Страниц пока нет', live: 'Нет опубликованных страниц', draft: 'Нет черновиков'}[filter];
        };
    });
</script>
@endpush
