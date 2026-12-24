@extends('layouts.admin')

@section('admin-title', 'Медиафайлы')

@section('content')
    <div class="admin-media">
        <section class="admin-card admin-media__upload" aria-labelledby="media-upload-title" data-media-drop>
            <div class="admin-media__upload-head">
                <span class="admin-media__symbol">
                    <x-admin.icon name="upload" :size="24"/>
                </span>
                <div>
                    <h2 id="media-upload-title">Загрузка изображения</h2>
                    <p id="media-formats">JPEG, PNG, GIF или WebP</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="admin-media__upload-form">
                @csrf
                <div class="admin-input admin-media__file-picker">
                    <label class="admin-media__file-label" for="media-file">Выбрать файл</label>
                    <span class="admin-media__file-name" id="media-file-name" aria-live="polite">Файл не выбран</span>
                    <input class="admin-media__file-input" id="media-file" name="file" type="file"
                           accept="image/jpeg,image/png,image/gif,image/webp" required
                           aria-describedby="media-formats{{ $errors->has('file') ? ' media-file-error' : '' }}"
                           @if ($errors->has('file')) aria-invalid="true" @endif>
                </div>
                <button type="submit" class="admin-btn admin-btn--primary" id="media-upload-submit" disabled>Загрузить</button>
                @error('file')
                    <p class="admin-media__error" id="media-file-error" role="alert">{{ $message }}</p>
                @enderror
            </form>
        </section>

        <section class="admin-card admin-media__library" aria-labelledby="media-library-title">
            <div class="admin-media__toolbar">
                <div class="admin-media__library-head">
                    <h2 id="media-library-title">Библиотека файлов</h2>
                    <span class="admin-badge">
                        <span class="admin-visually-hidden">Файлов в списке:</span>
                        {{ $files->items->count() }}
                    </span>
                </div>

                <form method="GET" action="{{ route('admin.media') }}" class="admin-media__filters" role="search" aria-label="Поиск медиафайлов">
                    <div class="admin-input-wrap admin-input-wrap--icon">
                        <x-admin.icon name="search" :size="20" class="admin-input-wrap__icon"/>
                        <label class="admin-visually-hidden" for="media-search">Имя или путь файла</label>
                        <input class="admin-input" id="media-search" type="search" name="q" value="{{ $q }}" placeholder="Имя или путь файла">
                    </div>
                    <label class="admin-visually-hidden" for="media-type">Тип файла</label>
                    <select class="admin-input" id="media-type" name="type">
                        <option value="">Все типы</option>
                        <option value="image" @selected($type === 'image')>Изображения</option>
                        <option value="document" @selected($type === 'document')>Документы</option>
                    </select>
                    <button type="submit" class="admin-btn admin-btn--tinted">Найти</button>
                    @if ($q !== '' || $type !== '')
                        <a class="admin-btn admin-btn--secondary" href="{{ route('admin.media') }}">Сбросить</a>
                    @endif
                </form>

                @error('name')
                    <p class="admin-media__error" role="alert">{{ $message }}</p>
                @enderror
                @error('path')
                    <p class="admin-media__error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            @if ($files->items->isNotEmpty())
                <ul class="admin-media__list" role="list">
                    @foreach ($files->items as $file)
                        <li class="admin-media__row">
                            <div class="admin-media__preview">
                                @if ($file['type'] === 'image')
                                    <a href="{{ $file['url'] }}" data-media-preview data-name="{{ $file['name'] }}" aria-label="Просмотреть {{ $file['name'] }}">
                                        <img src="{{ $file['url'] }}" alt="" width="64" height="48" loading="lazy" decoding="async">
                                    </a>
                                @else
                                    <x-admin.icon name="file-text" :size="24"/>
                                @endif
                            </div>
                            <div class="admin-media__identity">
                                <p class="admin-media__name">{{ $file['name'] }}</p>
                                <p class="admin-media__path">{{ $file['path'] }}</p>
                                <details class="admin-media__rename">
                                    <summary>Переименовать</summary>
                                    <form method="POST" action="{{ route('admin.media.rename') }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="path" value="{{ $file['path'] }}">
                                        <label for="media-name-{{ $loop->index }}">Имя файла с расширением</label>
                                        <input class="admin-input" id="media-name-{{ $loop->index }}" name="name" value="{{ old('path') === $file['path'] ? old('name', $file['name']) : $file['name'] }}" required maxlength="255">
                                        <button class="admin-btn admin-btn--sm" type="submit">Сохранить</button>
                                    </form>
                                </details>
                            </div>
                            <div class="admin-media__details">
                                <span class="admin-badge {{ $file['type'] === 'image' ? 'admin-media__image-badge' : '' }}">
                                    {{ $file['type'] === 'image' ? 'Изображение' : 'Документ' }}
                                </span>
                                <span class="admin-media__size">{{ number_format($file['size'] / 1024, 1, ',', ' ') }} КБ</span>
                            </div>
                            <form method="POST" action="{{ route('admin.media.destroy') }}" class="admin-media__actions">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="path" value="{{ $file['path'] }}">
                                <button type="submit" class="admin-btn admin-btn--sm admin-media__delete" aria-label="Удалить {{ $file['path'] }}">Удалить</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="admin-media__empty">
                    <span class="admin-media__symbol">
                        <x-admin.icon name="image" :size="24"/>
                    </span>
                    @if ($q !== '' || $type !== '')
                        <h3>Файлы не найдены</h3>
                        <p>Измените запрос или сбросьте фильтры.</p>
                    @else
                        <h3>Файлов пока нет</h3>
                        <p>Загрузите изображение, чтобы добавить его в библиотеку.</p>
                    @endif
                </div>
            @endif
        </section>
        <dialog class="admin-media__viewer" aria-labelledby="media-viewer-name">
            <form method="dialog"><button class="admin-btn" autofocus>Закрыть</button></form>
            <p id="media-viewer-name"></p>
            <img alt="">
        </dialog>
    </div>
@endsection
