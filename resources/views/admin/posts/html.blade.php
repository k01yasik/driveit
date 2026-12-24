@extends('layouts.admin')

@section('admin-title', 'Редактировать HTML')

@section('admin-actions')
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.posts.edit', ['id' => $post['id']]) }}">
        <x-admin.icon name="arrow-left" :size="20"/>К редактору поста
    </a>
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.posts.show', ['id' => $post['id']]) }}">
        <x-admin.icon name="eye" :size="20"/>Предпросмотр
    </a>
@endsection

@section('content')
    <section class="admin-card admin-post-form">
        <div class="admin-post-form__head">
            <span class="admin-post-form__badge" aria-hidden="true">
                <x-admin.icon name="file-text" :size="22"/>
            </span>
            <div>
                <h2 class="admin-panel__title">HTML-код публикации</h2>
                <p class="admin-post-form__sub">{{ $post['name'] }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.posts.html.update', ['id' => $post['id']]) }}">
            @csrf
            @method('PUT')

            <div class="admin-post-form__grid">
                <div class="admin-field">
                    <label class="admin-field__label" for="body">HTML-код</label>
                    <textarea class="admin-textarea admin-seo-code" name="body" id="body" rows="22" spellcheck="false" required>{{ old('body', $post['body']) }}</textarea>
                    @if ($errors->has('body'))
                        <p class="admin-field__error">{{ $errors->first('body') }}</p>
                    @endif
                    <p class="admin-field__hint">Теги очищаются от скриптов при сохранении.</p>
                </div>
            </div>

            <div class="admin-post-form__footer">
                <a class="admin-btn admin-btn--secondary" href="{{ route('admin.posts.edit', ['id' => $post['id']]) }}">Отмена</a>
                <button type="submit" class="admin-btn admin-btn--primary">Сохранить HTML</button>
            </div>
        </form>
    </section>
@endsection
