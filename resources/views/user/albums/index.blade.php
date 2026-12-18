@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @php
        $username = $user['username'];
    @endphp
    <div class="rd-container">
        <div class="rd-albums-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('user.profile', ['username' => $username]) }}">Профиль</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Альбомы</span>
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>Альбомы</h1>
                    <p class="rd-section-head__sub">Фото из поездок, встреч и гаража.</p>
                </div>
                @if ($currentUserProfile)
                    <div class="rd-section-head__sort">
                        <a class="rd-btn rd-btn--primary rd-btn--sm" href="{{ route('user.albums.create', ['username' => $username]) }}">
                            <x-rd.icon name="plus" /> Создать альбом
                        </a>
                    </div>
                @endif
            </div>

            @if ($albums->isEmpty())
                <article class="rd-friends-empty">
                    <span class="rd-friends-empty__icon"><x-rd.icon name="image" /></span>
                    @if ($currentUserProfile)
                        <h2>У вас пока нет альбомов</h2>
                        <p>Создайте первый альбом и загрузите в него фотографии.</p>
                        <a class="rd-btn rd-btn--primary" href="{{ route('user.albums.create', ['username' => $username]) }}">
                            <x-rd.icon name="plus" /> Создать альбом
                        </a>
                    @else
                        <h2>Альбомов пока нет</h2>
                        <p>Пользователь пока не добавил ни одного альбома.</p>
                    @endif
                </article>
            @else
                <section class="rd-albums-grid" aria-label="Альбомы">
                    @foreach ($albums as $album)
                        @php
                            $albumName = mb_strtoupper(mb_substr($album->name, 0, 1)) . mb_substr($album->name, 1);
                            $albumUrl = route('user.albums.show', ['username' => $username, 'albumname' => $album->name]);
                        @endphp
                        <article class="rd-album-card">
                            <a class="rd-album-card__cover" href="{{ $albumUrl }}">
                                <img src="{{ $album->cover_url }}" alt="{{ $albumName }}" loading="lazy">
                                <span class="rd-album-card__count"><x-rd.icon name="image" /> {{ $album->images_count }} фото</span>
                            </a>
                            <div class="rd-album-card__body">
                                <a class="rd-album-card__name" href="{{ $albumUrl }}">{{ $albumName }}</a>
                                @if ($currentUserProfile)
                                    <div class="rd-album-card__actions">
                                        <a class="rd-btn rd-btn--outline rd-btn--sm" href="{{ route('user.albums.edit', ['username' => $username, 'albumname' => $album->name]) }}">
                                            <x-rd.icon name="pencil" /> Переименовать
                                        </a>
                                        <form method="POST" action="{{ route('user.albums.destroy', ['username' => $username, 'albumname' => $album->name]) }}"
                                              data-confirm-submit
                                              data-confirm="Удалить альбом «{{ $album->name }}»? Все фото будут удалены.">
                                            @csrf
                                            @method('DELETE')
                                            <button class="rd-btn rd-btn--outline rd-btn--sm rd-btn--danger" type="submit">
                                                <x-rd.icon name="trash" /> Удалить
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </section>
            @endif
        </div>
    </div>
@endsection
