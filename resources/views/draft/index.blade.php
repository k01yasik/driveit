@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @php
        $username = $user['username'];
    @endphp
    <div class="rd-container">
        <div class="rd-author-page rd-author-page--narrow">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('user.profile', ['username' => $username]) }}">Профиль</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ __('Drafts') }}</span>
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>{{ __('Drafts') }}</h1>
                    <p class="rd-section-head__sub">Незавершённые заготовки постов — можно вернуться к ним позже.</p>
                </div>
            </div>

            <section class="rd-settings-card" aria-label="{{ __('Drafts') }}">
                <ul class="rd-draft-list" data-draft-list>
                    @forelse ($drafts as $draft)
                        <li class="rd-draft-list__item">
                            <a href="{{ route('draft.show', [$username, $draft['id']]) }}">
                                <x-rd.icon name="doc" />
                                <span>{{ $draft['title'] ?: $draft['slug'] }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="rd-draft-list__empty">{{ __('No results found') }}</li>
                    @endforelse
                </ul>
            </section>

            <section class="rd-settings-card" aria-labelledby="draft-create-title">
                <header class="rd-settings-card__head">
                    <div>
                        <h2 id="draft-create-title">Новый черновик</h2>
                        <p>Укажите ЧПУ и, при желании, заголовок и текст заготовки.</p>
                    </div>
                </header>

                @if ($errors->any())
                    <ul class="rd-settings-alert rd-settings-alert--error" role="alert">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif

                <form class="rd-author-form" method="POST" action="{{ route('draft.store', $username) }}">
                    @csrf
                    <div class="rd-field">
                        <label for="draft-slug">{{ __('Post slug') }}</label>
                        <input id="draft-slug" name="slug" required maxlength="191" value="{{ old('slug') }}"
                            @error('slug') aria-invalid="true" aria-describedby="draft-slug-error" @enderror>
                        @error('slug')
                            <p class="rd-field__error" id="draft-slug-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="rd-field">
                        <label for="draft-title">{{ __('Title') }}</label>
                        <input id="draft-title" name="title" maxlength="255" value="{{ old('title') }}"
                            @error('title') aria-invalid="true" aria-describedby="draft-title-error" @enderror>
                        @error('title')
                            <p class="rd-field__error" id="draft-title-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="rd-field">
                        <label for="draft-body">{{ __('Body') }}</label>
                        <textarea id="draft-body" name="body"
                            @error('body') aria-invalid="true" aria-describedby="draft-body-error" @enderror>{{ old('body') }}</textarea>
                        @error('body')
                            <p class="rd-field__error" id="draft-body-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="rd-settings-form__actions">
                        <button class="rd-btn rd-btn--primary" type="submit">{{ __('Save draft') }}</button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection
