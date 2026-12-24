@extends('layouts.admin')

@section('admin-title', 'Редактировать SEO-запись')

@section('admin-actions')
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.seo') }}">
        <x-admin.icon name="arrow-left" :size="20"/>К списку страниц
    </a>
@endsection

@section('content')
    <section class="admin-card admin-post-form">
        <div class="admin-post-form__head">
            <span class="admin-post-form__badge" aria-hidden="true">
                <x-admin.icon name="search" :size="22"/>
            </span>
            <div>
                <h2 class="admin-panel__title">SEO-запись</h2>
                <p class="admin-post-form__sub">{{ $result['route_name'] }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('seo.update', ['id' => $result['id']]) }}">
            @csrf
            @method('PUT')

            <div class="admin-post-form__grid">
                <div class="admin-field">
                    <label class="admin-field__label" for="route">Имя маршрута</label>
                    <input class="admin-input" name="route" id="route" type="text" value="{{ $result['route_name'] }}" disabled>
                </div>

                <div class="admin-field">
                    <label class="admin-field__label" for="title">Title</label>
                    <input class="admin-input" name="title" id="title" type="text" value="{{ old('title', $result['title']) }}" required>
                    @error('title') <p class="admin-field__error">{{ $message }}</p> @enderror
                </div>

                <div class="admin-field">
                    <label class="admin-field__label" for="description">Description</label>
                    <textarea class="admin-textarea" name="description" id="description" rows="3" required>{{ old('description', $result['description']) }}</textarea>
                    @error('description') <p class="admin-field__error">{{ $message }}</p> @enderror
                </div>

                <div class="admin-field">
                    <span class="admin-field__label">Индексация</span>
                    <div class="admin-check-row">
                        <input type="hidden" name="is_indexable" value="0">
                        <label class="admin-check-label">
                            <input class="admin-check" type="checkbox" name="is_indexable" value="1" @checked(old('is_indexable', $result['is_indexable'] ?? true))>
                            Индексировать страницу (index)
                        </label>
                        <input type="hidden" name="is_followable" value="0">
                        <label class="admin-check-label">
                            <input class="admin-check" type="checkbox" name="is_followable" value="1" @checked(old('is_followable', $result['is_followable'] ?? true))>
                            Переходить по ссылкам (follow)
                        </label>
                    </div>
                </div>
            </div>

            <div class="admin-post-form__footer">
                <a class="admin-btn admin-btn--secondary" href="{{ route('seo.show', ['id' => $result['id']]) }}">Отмена</a>
                <button type="submit" class="admin-btn admin-btn--primary">Обновить запись</button>
            </div>
        </form>
    </section>
@endsection
