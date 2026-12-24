@extends('layouts.admin')

@section('admin-title', 'Категории')

@push('admin-styles')
    <link rel="stylesheet" href="{{ asset('css/admin-categories.css') }}">
@endpush

@section('content')
    <details class="admin-card admin-category-form" @if ($errors->any()) open @endif>
        <summary class="admin-category-form__summary">
            <span class="admin-category-form__badge" aria-hidden="true">
                <x-admin.icon name="folder-plus" :size="28"/>
            </span>
            <h2 class="admin-panel__title">Новая категория</h2>
            <span class="admin-category-form__toggle" aria-hidden="true">
                <x-admin.icon name="chevron-down" :size="20"/>
            </span>
        </summary>
        <form method="POST" action="{{ route('admin.categories.store') }}" class="admin-form">
            @csrf
            <div class="admin-category-form__grid">
                <div class="admin-row-2">
                    <div class="admin-field">
                        <label class="admin-field__label required-label" for="cat-displayname">Название</label>
                        <input class="admin-input" id="cat-displayname" name="displayname" placeholder="Например, Тюнинг" value="{{ old('displayname') }}" required>
                    </div>
                    <div class="admin-field">
                        <label class="admin-field__label required-label" for="cat-name">Slug</label>
                        <input class="admin-input" id="cat-name" name="name" placeholder="tuning" value="{{ old('name') }}" aria-describedby="cat-slug-help" required>
                        <small id="cat-slug-help">Латинские буквы, цифры и дефис</small>
                    </div>
                </div>
                <div class="admin-row-2">
                    <div class="admin-field">
                        <label class="admin-field__label" for="cat-parent">Родительская категория</label>
                        <select class="admin-input" id="cat-parent" name="parent_id">
                            <option value="">Без родительской категории</option>
                            @foreach ($parents as $parent)
                                <option value="{{ $parent->id }}" @selected((string) old('parent_id') === (string) $parent->id)>{{ $parent->displayname }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin-field">
                        <label class="admin-field__label" for="cat-sort">Порядок</label>
                        <input class="admin-input" aria-describedby="cat-order-help" id="cat-sort" name="sort_order" type="number" min="0" value="{{ old('sort_order', 0) }}">
                        <small id="cat-order-help">Меньшее число — выше в списке</small>
                    </div>
                </div>
                <div class="admin-field">
                    <label class="admin-field__label" for="cat-description">Описание</label>
                    <textarea class="admin-textarea" id="cat-description" name="description" rows="2" placeholder="Краткое описание категории">{{ old('description') }}</textarea>
                </div>
            </div>
            <div class="admin-category-form__footer">
                <small>* Обязательные поля</small>
                <button type="reset" class="admin-btn admin-btn--secondary">Отмена</button>
                <button type="submit" class="admin-btn admin-btn--primary"><x-admin.icon name="plus" :size="18"/> Добавить категорию</button>
            </div>
        </form>
    </details>

    <section class="admin-card admin-content-card">
        <div class="admin-table-wrap">
            <table class="admin-table admin-content-table">
                <thead>
                <tr>
                    <th scope="col">Категория</th>
                    <th scope="col">Slug</th>
                    <th scope="col">Порядок</th>
                    <th scope="col">Действия</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $row)
                    @php $category = $row['category']; @endphp
                    <tr>
                        <td>
                            <span class="category-tree-label" style="--depth: {{ $row['depth'] }}">@if ($row['depth'])<i aria-hidden="true"></i>@endif{{ $category->displayname }}</span>
                        </td>
                        <td>{{ $category->name }}</td>
                        <td>{{ $category->sort_order }}</td>
                        <td>
                            <button type="button" class="category-actions" popovertarget="category-{{ $category->id }}" aria-label="Действия с категорией {{ $category->displayname }}">⋯</button>
                            <div popover id="category-{{ $category->id }}" class="category-editor" role="dialog" aria-labelledby="editor-title-{{ $category->id }}">
                                <header>
                                    <strong id="editor-title-{{ $category->id }}">Редактирование категории</strong>
                                    <button type="button" popovertarget="category-{{ $category->id }}" popovertargetaction="hide" aria-label="Закрыть">×</button>
                                </header>
                                <form method="POST" action="{{ route('admin.categories.update', $category) }}">
                                    @csrf @method('PUT')
                                    <label>Название<input autofocus class="admin-input" name="displayname" value="{{ $category->displayname }}" required></label>
                                    <label>Slug<input class="admin-input" name="name" value="{{ $category->name }}" required></label>
                                    <label>Описание<textarea class="admin-textarea" name="description" rows="2">{{ $category->description }}</textarea></label>
                                    <label>Порядок<input class="admin-input" name="sort_order" type="number" min="0" value="{{ $category->sort_order }}"></label>
                                    <button type="submit" class="admin-btn admin-btn--primary">Сохранить</button>
                                </form>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="category-delete">Удалить категорию</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="admin-empty-cell">Категорий пока нет</td></tr>
                @endforelse
            </tbody>
            </table>
        </div>
    </section>
@endsection
