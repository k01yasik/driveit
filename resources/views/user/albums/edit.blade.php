@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @php
        $username = $user['username'];
    @endphp
    <div class="rd-container">
        <div class="rd-albums-page rd-albums-page--narrow">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('user.profile', ['username' => $username]) }}">Профиль</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('user.albums.index', ['username' => $username]) }}">Альбомы</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Переименовать альбом</span>
            </nav>

            <section class="rd-album-form-card" aria-label="Переименовать альбом">
                <h1>Переименовать альбом</h1>
                <form method="POST" action="{{ route('user.albums.update', ['username' => $username, 'albumname' => $album->name]) }}">
                    @csrf
                    @method('PUT')
                    <label class="rd-album-form-card__label" for="name">Название альбома</label>
                    <input class="rd-album-form-card__input" name="name" id="name" type="text"
                           value="{{ is_string(old('name')) ? old('name') : $album->name }}" maxlength="191" required
                           @error('name') aria-invalid="true" aria-describedby="album-name-error" @enderror>
                    @error('name')
                        <p class="rd-album-form-card__error" id="album-name-error" role="alert">{{ $message }}</p>
                    @enderror
                    <p class="rd-album-form-card__hint">Буквы, цифры, дефис и подчёркивание. Имена «create» и «posts» зарезервированы.</p>
                    <div class="rd-album-form-card__actions">
                        <button class="rd-btn rd-btn--primary" type="submit">Сохранить</button>
                        <a class="rd-btn rd-btn--outline" href="{{ route('user.albums.index', ['username' => $username]) }}">Отмена</a>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection
