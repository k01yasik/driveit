@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @php
        $username = $user['username'];
        $albumName = $album->name;
        $albumTitle = mb_strtoupper(mb_substr($albumName, 0, 1)) . mb_substr($albumName, 1);
        $albumUrl = route('user.albums.show', ['username' => $username, 'albumname' => $albumName]);
        $coverUrl = route('user.albums.cover', ['username' => $username, 'albumname' => $albumName]);
    @endphp
    <div class="rd-container">
        <div class="rd-albums-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('user.profile', ['username' => $username]) }}">Профиль</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('user.albums.index', ['username' => $username]) }}">Альбомы</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ $albumName }}</span>
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>{{ $albumTitle }}</h1>
                    <p class="rd-section-head__sub" data-album-count>{{ count($images) }} фото</p>
                </div>
                @if ($currentUserProfile)
                    <div class="rd-section-head__sort rd-album-toolbar">
                        <a class="rd-btn rd-btn--outline rd-btn--sm" href="{{ route('user.albums.edit', ['username' => $username, 'albumname' => $albumName]) }}">
                            <x-rd.icon name="pencil" /> Переименовать
                        </a>
                        <form method="POST" action="{{ route('user.albums.destroy', ['username' => $username, 'albumname' => $albumName]) }}"
                              data-confirm-submit
                              data-confirm="Удалить альбом «{{ $albumName }}»? Все фото будут удалены.">
                            @csrf
                            @method('DELETE')
                            <button class="rd-btn rd-btn--outline rd-btn--sm rd-btn--danger" type="submit">
                                <x-rd.icon name="trash" /> Удалить альбом
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            @if ($currentUserProfile)
                <div class="rd-album-upload" data-album-upload
                     data-upload-url="{{ route('user.albums.image.upload') }}"
                     data-album-name="{{ $albumName }}"
                     data-album-id="{{ $album->id }}"
                     data-cover-url="{{ $coverUrl }}">
                    <input class="rd-sr" type="file" id="album-upload-input" accept="image/jpeg,image/png" multiple
                           name="images_upload[]" data-album-upload-input>
                    <label class="rd-album-upload__zone" for="album-upload-input">
                        <span class="rd-album-upload__icon"><x-rd.icon name="image" /></span>
                        <span class="rd-album-upload__text">
                            <strong>Добавить фото</strong>
                            <span>Перетащите файлы сюда или выберите на устройстве — JPEG и PNG до 5 МБ.</span>
                        </span>
                    </label>
                    <progress class="rd-album-upload__progress" max="100" hidden data-album-upload-progress></progress>
                    <p class="rd-album-upload__error" role="alert" hidden data-album-upload-error></p>
                </div>
            @endif

            <section class="rd-album-grid" data-album-grid aria-label="Фотографии альбома">
                @foreach ($images as $image)
                    @php
                        $thumb = $image['url_thumbnail'] ?: $image['url'];
                        $isCover = $album->cover && $album->cover === $thumb;
                    @endphp
                    <figure class="rd-photo {{ $image['is_favorited'] ? 'is-favorited' : '' }}"
                            data-photo
                            data-photo-id="{{ $image['id'] }}"
                            data-url="{{ $image['url'] }}"
                            data-thumb="{{ $thumb }}">
                        <button type="button" class="rd-photo__open" data-photo-open aria-label="Открыть фото «{{ $image['name'] }}»">
                            <img class="rd-photo__img" src="{{ $thumb }}" alt="{{ $image['name'] }}" loading="lazy">
                        </button>
                        @if ($currentUserProfile)
                            <div class="rd-photo__tools">
                                <button type="button" class="rd-photo__tool" title="Удалить фото" aria-label="Удалить фото"
                                        data-photo-delete data-id="{{ $image['id'] }}" data-album="{{ $album->id }}">
                                    <x-rd.icon name="x" />
                                </button>
                                <button type="button" class="rd-photo__tool" title="Сделать обложкой" aria-label="Сделать обложкой"
                                        data-photo-cover data-image-id="{{ $image['id'] }}" data-cover-url="{{ $coverUrl }}">
                                    <x-rd.icon name="image" />
                                </button>
                            </div>
                        @endif
                        @if ($isCover)
                            <span class="rd-photo__cover-badge" data-photo-cover-badge>Обложка</span>
                        @endif
                        <figcaption class="rd-photo__footer">
                            <button type="button" class="rd-photo__like {{ $image['is_favorited'] ? 'is-liked' : '' }}"
                                    data-photo-like data-id="{{ $image['id'] }}"
                                    data-liked="{{ $image['is_favorited'] ? 'true' : 'false' }}"
                                    aria-pressed="{{ $image['is_favorited'] ? 'true' : 'false' }}" title="Нравится">
                                <x-rd.icon name="heart" />
                                <span data-photo-likes>{{ $image['favorites_count'] }}</span>
                            </button>
                        </figcaption>
                    </figure>
                @endforeach
            </section>

            <div class="rd-album-empty" data-album-empty @if (count($images) > 0) hidden @endif>
                <span class="rd-friends-empty__icon"><x-rd.icon name="image" /></span>
                <h2>В альбоме пока нет фото</h2>
                @if ($currentUserProfile)
                    <p>Загрузите первые снимки — перетащите файлы в область выше.</p>
                @else
                    <p>Автор ещё не добавил сюда фотографии.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
