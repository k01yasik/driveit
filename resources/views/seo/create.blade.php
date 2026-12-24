@extends('layouts.admin')

@section('admin-title', 'Создать SEO-запись')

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
                <h2 class="admin-panel__title">Новая SEO-запись</h2>
                <p class="admin-post-form__sub">Метатеги для страницы с заданным именем маршрута</p>
            </div>
        </div>

        <form method="POST" action="{{ route('seo.store') }}">
            @csrf

            <div class="admin-post-form__grid">
                <div class="admin-field">
                    <label class="admin-field__label" for="route">Имя маршрута</label>
                    <input class="admin-input" name="route" id="route" type="text" autocomplete="off" value="{{ old('route') }}" required>
                    @error('route') <p class="admin-field__error">{{ $message }}</p> @enderror
                </div>

                <div class="admin-field">
                    <label class="admin-field__label" for="title">Title</label>
                    <input class="admin-input" name="title" id="title" type="text" autocomplete="off" value="{{ old('title') }}" required>
                    @error('title') <p class="admin-field__error">{{ $message }}</p> @enderror
                </div>

                <div class="admin-field">
                    <label class="admin-field__label" for="description">Description</label>
                    <textarea class="admin-textarea" name="description" id="description" rows="3" required>{{ old('description') }}</textarea>
                    @error('description') <p class="admin-field__error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="admin-post-form__footer">
                <a class="admin-btn admin-btn--secondary" href="{{ route('admin.seo') }}">Отмена</a>
                <button type="submit" class="admin-btn admin-btn--primary">Создать запись</button>
            </div>
        </form>
    </section>
@endsection
