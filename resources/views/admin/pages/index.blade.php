@extends('layouts.admin')

@section('admin-title', 'Страницы')

@section('content')
    <section class="admin-card admin-content-card">
        <form method="POST" action="{{ route('admin.pages.store') }}" class="admin-form">
            @csrf
            <h2 class="admin-panel__title">Новая страница</h2>
            <div class="admin-row-2">
                <div class="admin-field">
                    <label class="admin-field__label" for="page-title">Заголовок</label>
                    <input class="admin-input" id="page-title" name="title" type="text" value="{{ old('title') }}" required>
                </div>
                <div class="admin-field">
                    <label class="admin-field__label" for="page-slug">Slug</label>
                    <input class="admin-input" id="page-slug" name="slug" type="text" value="{{ old('slug') }}" required>
                </div>
            </div>
            <div class="admin-field">
                <label class="admin-field__label" for="page-body">Текст (HTML)</label>
                <textarea class="admin-textarea" id="page-body" name="body" rows="6">{{ old('body') }}</textarea>
            </div>
            <div class="admin-row-2">
                <div class="admin-field">
                    <label class="admin-field__label" for="page-meta-title">Meta title</label>
                    <input class="admin-input" id="page-meta-title" name="meta_title" type="text" value="{{ old('meta_title') }}">
                </div>
                <div class="admin-field">
                    <label class="admin-field__label" for="page-meta-desc">Meta description</label>
                    <input class="admin-input" id="page-meta-desc" name="meta_description" type="text" value="{{ old('meta_description') }}">
                </div>
            </div>
            <input type="hidden" name="is_published" value="0">
            <label class="admin-check-label"><input type="checkbox" name="is_published" value="1" checked> Опубликована</label>
            <button type="submit" class="admin-btn admin-btn--primary">Добавить страницу</button>
        </form>

        <table class="admin-table admin-content-table">
            <thead>
                <tr>
                    <th scope="col">Страница</th>
                    <th scope="col">Slug</th>
                    <th scope="col">Статус</th>
                    <th scope="col">Действия</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pages as $page)
                    <tr>
                        <td>{{ $page->title }}</td>
                        <td>{{ $page->slug }}</td>
                        <td>{{ $page->is_published ? 'Опубликована' : 'Черновик' }}</td>
                        <td>
                            <details class="admin-menu">
                                <summary aria-label="Действия со страницей {{ $page->title }}">⋯</summary>
                                <div class="admin-menu__panel">
                                    <form method="POST" action="{{ route('admin.pages.update', $page) }}">
                                        @csrf @method('PUT')
                                        <input class="admin-input" name="title" value="{{ $page->title }}" required>
                                        <input class="admin-input" name="slug" value="{{ $page->slug }}" required>
                                        <textarea class="admin-textarea" name="body" rows="4">{{ $page->body }}</textarea>
                                        <input class="admin-input" name="meta_title" value="{{ $page->meta_title }}" placeholder="Meta title">
                                        <input class="admin-input" name="meta_description" value="{{ $page->meta_description }}" placeholder="Meta description">
                                        <input type="hidden" name="is_published" value="0">
                                        <label><input type="checkbox" name="is_published" value="1" @checked($page->is_published)> Опубликована</label>
                                        <button type="submit" class="admin-btn admin-btn--secondary admin-btn--sm">Сохранить</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.pages.destroy', $page) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="admin-btn admin-btn--sm">Удалить</button>
                                    </form>
                                </div>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="admin-empty-cell">Страниц пока нет</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
