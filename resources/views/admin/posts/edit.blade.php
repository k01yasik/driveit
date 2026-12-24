@extends('layouts.admin')

@section('admin-title', 'Редактировать пост')

@section('admin-actions')
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.posts') }}">
        <x-admin.icon name="arrow-left" :size="20"/>К списку публикаций
    </a>
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.posts.html', ['id' => $post['id']]) }}">
        <x-admin.icon name="file-text" :size="20"/>Редактировать HTML
    </a>
@endsection

@section('content')
    <section class="admin-card admin-post-form">
        <div class="admin-post-form__head">
            <span class="admin-post-form__badge" aria-hidden="true">
                <x-admin.icon name="pencil" :size="22"/>
            </span>
            <div>
                <h2 class="admin-panel__title">Редактирование поста</h2>
                <p class="admin-post-form__sub">{{ $post['name'] }}</p>
            </div>
        </div>

        <form enctype="multipart/form-data" id="post_upload_image">
            <input type="file" id="post_upload_image_input" accept="image/jpeg,image/png" name="post_upload_image" class="admin-visually-hidden">
        </form>

        <form method="POST" action="{{ route('admin.posts.update', ['id' => $post['id']]) }}" id="create-post-form">
            @csrf
            @method('PUT')
            <input type="hidden" id="image" name="image" value="{{ old('image', $post['image_path']) }}">
            <textarea name="body" id="body" class="admin-visually-hidden">{{ old('body', $post['body']) }}</textarea>
            <textarea name="caption" id="caption" class="admin-visually-hidden">{{ old('caption', $post['caption']) }}</textarea>

            <div class="admin-post-form__grid">
                <div class="admin-row-2">
                    <div class="admin-field">
                        <label class="admin-field__label" for="title">Title (SEO)</label>
                        <input class="admin-input" name="title" id="title" type="text" value="{{ old('title', $post['title']) }}" required>
                    </div>
                    <div class="admin-field">
                        <label class="admin-field__label" for="name">Заголовок публикации</label>
                        <input class="admin-input" name="name" id="name" type="text" value="{{ old('name', $post['name']) }}" required>
                    </div>
                </div>

                <div class="admin-row-2">
                    <div class="admin-field">
                        <label class="admin-field__label" for="description">Описание (SEO)</label>
                        <input class="admin-input" name="description" id="description" type="text" value="{{ old('description', $post['description']) }}" required>
                    </div>
                    @include('admin.posts.partials.category-select')
                </div>

                <div class="admin-field">
                    <span class="admin-field__label">Обложка</span>
                    <div class="admin-cover">
                        <div class="admin-cover__preview">
                            <img class="uploaded-image" src="{{ old('image', $post['image_path']) }}" alt="">
                        </div>
                        <div class="admin-cover__actions">
                            <span class="post_upload_image_button admin-btn admin-btn--secondary" role="button" tabindex="0">
                                <x-admin.icon name="image" :size="20"/>Заменить обложку
                            </span>
                            <span class="admin-field__hint">JPEG или PNG</span>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <div class="admin-post-form__grid">
            <div class="admin-field">
                <span class="admin-field__label">Текст публикации</span>
                @include('components.texteditor', ['type' => 'post'])
            </div>
        </div>

        <div class="admin-post-form__footer">
            <a class="admin-btn admin-btn--secondary" href="{{ route('admin.posts.show', ['id' => $post['id']]) }}">Предпросмотр</a>
            <button type="button" class="admin-btn admin-btn--primary submit-edit-post-form">Сохранить изменения</button>
        </div>
    </section>
@endsection
