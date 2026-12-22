@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @php
        $username = auth()->user()->username;
        $selectedCategory = old('category', $selectedCategoryId);
        $scheduledAt = old('publish_at', $post?->is_published && !$post->isPublished() ? $post->publicationDate()?->format('Y-m-d\TH:i') : null);
        $defaultPublication = $post === null ? ($defaultPublication ?? 'now') : 'keep';
        if ($defaultPublication === 'draft') {
            $defaultPublication = 'keep';
        } elseif ($defaultPublication === 'scheduled') {
            $defaultPublication = ($scheduledAllowed ?? true) ? 'schedule' : 'now';
        }
    @endphp
    <div class="rd-container">
        <div class="rd-author-page rd-author-page--narrow">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('user.profile', ['username' => $username]) }}">Профиль</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('user.posts.index', $username) }}">Мои посты</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ $post ? 'Редактирование поста' : 'Новый пост' }}</span>
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>{{ $post ? 'Редактирование поста' : 'Новый пост' }}</h1>
                    <p class="rd-section-head__sub">Заголовок, категория, обложка и текст публикации.</p>
                </div>
                @if ($post?->isPublished())
                    <div class="rd-section-head__sort">
                        <a class="rd-btn rd-btn--outline rd-btn--sm" href="{{ route('posts.show', $post->slug) }}">Открыть пост</a>
                    </div>
                @endif
            </div>

            @if (session('status'))
                <p class="rd-settings-alert rd-settings-alert--success" role="status">{{ session('status') }}</p>
            @endif

            <form class="rd-settings-card rd-author-form" data-author-post-form method="POST"
                  action="{{ $post ? route('user.posts.update', [$username, $post]) : route('user.posts.store', $username) }}">
                @csrf
                @if ($post)
                    @method('PUT')
                    @include('user.posts.status')
                @endif

                @include('user.posts.field', ['field' => 'name', 'label' => 'Заголовок', 'value' => old('name', $post?->name), 'max' => 255])
                <div class="rd-field">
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
                        <p class="rd-field__error" id="category-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                @include('user.posts.field', ['field' => 'image_path', 'label' => 'Ссылка на обложку', 'value' => old('image_path', $post?->image_path), 'max' => 2048])
                @include('user.posts.field', ['field' => 'caption', 'label' => 'Анонс для ленты', 'value' => old('caption', $post?->caption), 'type' => 'textarea', 'max' => 5000])

                <fieldset class="rd-field rd-route-fields">
                    <legend>Характеристики маршрута</legend>
                    <p class="rd-field__hint">Заполняется для категории «Маршруты» — показывается в карточке и на странице маршрута.</p>
                    <label for="route-start">Начальная точка</label>
                    <input id="route-start" name="start_location" type="text" maxlength="255" value="{{ old('start_location', $route?->start_location) }}">
                    <label for="route-end">Конечная точка</label>
                    <input id="route-end" name="end_location" type="text" maxlength="255" value="{{ old('end_location', $route?->end_location) }}">
                    <label for="route-distance">Длина, км</label>
                    <input id="route-distance" name="distance_km" type="number" min="0" max="20000" value="{{ old('distance_km', $route?->distance_km) }}">
                    <label for="route-duration">Время в пути, минут</label>
                    <input id="route-duration" name="duration_minutes" type="number" min="0" max="20000" value="{{ old('duration_minutes', $route?->duration_minutes) }}">
                    <label for="route-region">Регион</label>
                    <input id="route-region" name="region" type="text" maxlength="100" value="{{ old('region', $route?->region) }}">
                    <label for="route-road-type">Тип дороги</label>
                    <select id="route-road-type" name="road_type">
                        <option value="">Не указан</option>
                        @foreach (\App\PostRoute::ROAD_TYPES as $value => $label)
                            <option value="{{ $value }}" @selected(old('road_type', $route?->road_type) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <label for="route-coordinates">Координаты</label>
                    <textarea id="route-coordinates" name="coordinates" rows="2" maxlength="2000" placeholder="55.75,37.62;55.79,49.12">{{ old('coordinates', $route?->coordinates) }}</textarea>
                </fieldset>

                <div class="rd-field rd-author-body">
                    <label for="author-post-body" id="author-post-body-label">Текст поста</label>
                    <div data-author-post-toolbar class="rd-author-toolbar" role="group" aria-label="Форматирование текста" hidden>
                        <button class="rd-btn rd-btn--outline rd-btn--sm" type="button" data-format="bold">Жирный</button>
                        <button class="rd-btn rd-btn--outline rd-btn--sm" type="button" data-format="italic">Курсив</button>
                        <button class="rd-btn rd-btn--outline rd-btn--sm" type="button" data-format="insertUnorderedList">Список</button>
                    </div>
                    <textarea id="author-post-body" name="body" rows="8" maxlength="60000" required
                        @error('body') aria-invalid="true" aria-describedby="author-post-body-error" @enderror>{{ $body }}</textarea>
                    <div id="author-post-rich-body" class="rd-author-rich-body" role="textbox" aria-multiline="true"
                        aria-labelledby="author-post-body-label" aria-required="true" contenteditable="true" hidden
                        @error('body') aria-invalid="true" aria-describedby="author-post-body-error" @enderror></div>
                    @error('body')
                        <p class="rd-field__error" id="author-post-body-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                @if ($post?->archived_at === null)
                    <div class="rd-field">
                        <label for="publication">Публикация</label>
                        <select id="publication" name="publication" aria-describedby="publication-hint @error('publication') publication-error @enderror"
                            @error('publication') aria-invalid="true" @enderror>
                            <option value="keep" @selected(old('publication', $defaultPublication) === 'keep')>{{ $post ? 'Сохранить текущий статус' : 'Сохранить без публикации' }}</option>
                            <option value="now" @selected(old('publication', $defaultPublication) === 'now')>Опубликовать сейчас</option>
                            @if ($scheduledAllowed ?? true)
                                <option value="schedule" @selected(old('publication', $defaultPublication) === 'schedule')>Запланировать публикацию</option>
                            @endif
                        </select>
                        <p class="rd-field__hint" id="publication-hint">
                        @if ($post?->isPublished())
                            Если изменить дату публикации, пост будет скрыт до нового срока.
                        @else
                            При планировании пост появится в ленте в указанное время.
                        @endif
                        </p>
                        @error('publication')
                            <p class="rd-field__error" id="publication-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="rd-field" data-author-post-date>
                        <label for="publish_at">Дата и время ({{ config('app.timezone') }})</label>
                        <input id="publish_at" name="publish_at" type="datetime-local"
                               value="{{ is_string($scheduledAt) ? $scheduledAt : '' }}"
                               @error('publish_at') aria-invalid="true" aria-describedby="publish-at-error" @enderror>
                        @error('publish_at')
                            <p class="rd-field__error" id="publish-at-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                    <input type="hidden" name="publication" value="keep">
                @endif

                <div class="rd-settings-form__actions">
                    <button class="rd-btn rd-btn--primary" type="submit">Сохранить</button>
                </div>
            </form>

            @if ($post?->is_published && $post->archived_at === null)
                <form class="rd-settings-card rd-author-unpublish" method="POST" action="{{ route('user.posts.unpublish', [$username, $post]) }}">
                    @csrf
                    @method('PUT')
                    <button class="rd-btn rd-btn--outline" type="submit">
                        {{ $post->isPublished() ? 'Снять с публикации' : 'Отменить запланированную публикацию' }}
                    </button>
                </form>
            @endif
        </div>
    </div>
@endsection
