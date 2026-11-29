@extends('layouts.profile')

@section('main-class', 'author-post-main')

@section('content')
    @php
        $username = auth()->user()->username;
        $selectedCategory = old('category', $selectedCategoryId);
        $scheduledAt = old('publish_at', $post?->is_published && !$post->isPublished() ? $post->publicationDate()?->format('Y-m-d\TH:i') : null);
    @endphp
    <section class="author-posts">
        <header class="author-posts-heading">
            <div>
                <a href="{{ route('user.posts.index', $username) }}">Мои посты</a>
                <h1>{{ $post ? 'Редактирование поста' : 'Новый пост' }}</h1>
            </div>
            @if ($post?->isPublished())
                <a class="author-post-button author-post-secondary" href="{{ route('posts.show', $post->slug) }}">Открыть пост</a>
            @endif
        </header>

        @if (session('status'))
            <p class="author-post-panel" role="status">{{ session('status') }}</p>
        @endif

        <form class="author-post-panel author-post-form" data-author-post-form method="POST"
              action="{{ $post ? route('user.posts.update', [$username, $post]) : route('user.posts.store', $username) }}">
            @csrf
            @if ($post)
                @method('PUT')
                @include('user.posts.status')
            @endif

            @include('user.posts.field', ['field' => 'name', 'label' => 'Заголовок', 'value' => old('name', $post?->name), 'max' => 255])
            <div class="author-post-field">
                <label for="category">Категория</label>
                <select id="category" name="category" required @error('category') aria-invalid="true" aria-describedby="category-error" @enderror>
                    <option value="">Выберите категорию</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(is_scalar($selectedCategory) && (string) $selectedCategory === (string) $category->id)>
                            {{ $category->parentId === null ? '' : '— ' }}{{ mb_ucfirst($category->displayName) }}
                        </option>
                    @endforeach
                </select>
                @error('category')
                    <p class="author-post-error" id="category-error">{{ $message }}</p>
                @enderror
            </div>
            @include('user.posts.field', ['field' => 'image_path', 'label' => 'Ссылка на обложку', 'value' => old('image_path', $post?->image_path), 'max' => 2048])
            @include('user.posts.field', ['field' => 'caption', 'label' => 'Анонс для ленты', 'value' => old('caption', $post?->caption), 'type' => 'textarea', 'max' => 5000])

            <div class="author-post-field">
                <label for="author-post-body" id="author-post-body-label">Текст поста</label>
                <div data-author-post-toolbar class="author-post-actions" role="group" aria-label="Форматирование текста" hidden>
                    <button class="author-post-button author-post-secondary" type="button" data-format="bold">Жирный</button>
                    <button class="author-post-button author-post-secondary" type="button" data-format="italic">Курсив</button>
                    <button class="author-post-button author-post-secondary" type="button" data-format="insertUnorderedList">Список</button>
                </div>
                <textarea id="author-post-body" name="body" rows="8" maxlength="60000" required
                    @error('body') aria-invalid="true" aria-describedby="author-post-body-error" @enderror>{{ $body }}</textarea>
                <div id="author-post-rich-body" class="author-post-rich-body" role="textbox" aria-multiline="true"
                    aria-labelledby="author-post-body-label" aria-required="true" contenteditable="true" hidden
                    @error('body') aria-invalid="true" aria-describedby="author-post-body-error" @enderror></div>
                @error('body')
                    <p class="author-post-error" id="author-post-body-error">{{ $message }}</p>
                @enderror
            </div>

            @if ($post?->archived_at === null)
                <div class="author-post-field">
                    <label for="publication">Публикация</label>
                    <select id="publication" name="publication" aria-describedby="publication-hint @error('publication') publication-error @enderror"
                        @error('publication') aria-invalid="true" @enderror>
                        <option value="keep" @selected(old('publication', 'keep') === 'keep')>{{ $post ? 'Сохранить текущий статус' : 'Сохранить без публикации' }}</option>
                        <option value="now" @selected(old('publication') === 'now')>Опубликовать сейчас</option>
                        <option value="schedule" @selected(old('publication') === 'schedule')>Запланировать публикацию</option>
                    </select>
                    <p class="author-post-status" id="publication-hint">
                    @if ($post?->isPublished())
                        Если изменить дату публикации, пост будет скрыт до нового срока.
                    @else
                        При планировании пост появится в ленте в указанное время.
                    @endif
                    </p>
                    @error('publication')
                        <p class="author-post-error" id="publication-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="author-post-field" data-author-post-date>
                    <label for="publish_at">Дата и время ({{ config('app.timezone') }})</label>
                    <input id="publish_at" name="publish_at" type="datetime-local"
                           value="{{ is_string($scheduledAt) ? $scheduledAt : '' }}"
                           @error('publish_at') aria-invalid="true" aria-describedby="publish-at-error" @enderror>
                    @error('publish_at')
                        <p class="author-post-error" id="publish-at-error">{{ $message }}</p>
                    @enderror
                </div>
            @else
                <input type="hidden" name="publication" value="keep">
            @endif

            <div class="author-post-actions">
                <button class="author-post-button" type="submit">Сохранить</button>
            </div>
        </form>

        @if ($post?->is_published && $post->archived_at === null)
            <form class="author-post-panel" method="POST" action="{{ route('user.posts.unpublish', [$username, $post]) }}">
                @csrf
                @method('PUT')
                <button class="author-post-button author-post-secondary" type="submit">
                    {{ $post->isPublished() ? 'Снять с публикации' : 'Отменить запланированную публикацию' }}
                </button>
            </form>
        @endif
    </section>
@endsection
