@extends('layouts.admin')

@section('admin-title', 'Категории')

@section('content')
    <section class="admin-card admin-category-form">
        <form method="POST" action="{{ route('admin.categories.store') }}" class="admin-form">
            @csrf
            <div class="admin-category-form__head">
                <span class="admin-category-form__badge" aria-hidden="true">
                    <x-admin.icon name="plus" :size="20"/>
                </span>
                <h2 class="admin-panel__title">Новая категория</h2>
            </div>
            <div class="admin-category-form__grid">
                <div class="admin-row-2">
                    <div class="admin-field">
                        <label class="admin-field__label" for="cat-name">Slug (name)</label>
                        <input class="admin-input" id="cat-name" name="name" type="text" value="{{ old('name') }}" required>
                    </div>
                    <div class="admin-field">
                        <label class="admin-field__label" for="cat-displayname">Название</label>
                        <input class="admin-input" id="cat-displayname" name="displayname" type="text" value="{{ old('displayname') }}" required>
                    </div>
                </div>
                <div class="admin-row-2">
                    <div class="admin-field">
                        <label class="admin-field__label" for="cat-parent">Родитель</label>
                        <select class="admin-input" id="cat-parent" name="parent_id">
                            <option value="">—</option>
                            @foreach ($parents as $parent)
                                <option value="{{ $parent->id }}" @selected((string) old('parent_id') === (string) $parent->id)>{{ $parent->displayname }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin-field">
                        <label class="admin-field__label" for="cat-sort">Порядок</label>
                        <input class="admin-input" id="cat-sort" name="sort_order" type="number" min="0" value="{{ old('sort_order', 0) }}">
                    </div>
                </div>
                <div class="admin-field">
                    <label class="admin-field__label" for="cat-description">Описание</label>
                    <textarea class="admin-textarea" id="cat-description" name="description" rows="2">{{ old('description') }}</textarea>
                </div>
            </div>
            <div class="admin-category-form__footer">
                <button type="reset" class="admin-btn admin-btn--secondary">Отмена</button>
                <button type="submit" class="admin-btn admin-btn--primary">Добавить категорию</button>
            </div>
        </form>
    </section>

    <section class="admin-card admin-content-card">
        <table class="admin-table admin-content-table admin-categories-table">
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
                            <span style="padding-left: {{ $row['depth'] * 20 }}px">{{ $category->displayname }}</span>
                        </td>
                        <td>{{ $category->name }}</td>
                        <td>{{ $category->sort_order }}</td>
                        <td>
                            <details class="admin-menu">
                                <summary aria-label="Действия с категорией {{ $category->displayname }}">⋯</summary>
                                <div class="admin-menu__panel">
                                    <form method="POST" action="{{ route('admin.categories.update', $category) }}">
                                        @csrf @method('PUT')
                                        <input class="admin-input" name="name" value="{{ $category->name }}" required>
                                        <input class="admin-input" name="displayname" value="{{ $category->displayname }}" required>
                                        <input class="admin-input" name="description" value="{{ $category->description }}" placeholder="Описание">
                                        <input class="admin-input" name="sort_order" type="number" value="{{ $category->sort_order }}">
                                        <button type="submit" class="admin-btn admin-btn--secondary admin-btn--sm">Сохранить</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="admin-btn admin-btn--sm">Удалить</button>
                                    </form>
                                </div>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="admin-empty-cell">Категорий пока нет</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
