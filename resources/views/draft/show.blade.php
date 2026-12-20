@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @php
        $username = $user['username'];
        $title = $draft['title'] ?: $draft['slug'];
    @endphp
    <div class="rd-container">
        <div class="rd-author-page rd-author-page--narrow">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('user.profile', ['username' => $username]) }}">Профиль</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('draft.index', $username) }}">{{ __('Drafts') }}</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ $title }}</span>
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>{{ $title }}</h1>
                    @if (!empty($draft['description']))
                        <p class="rd-section-head__sub">{{ $draft['description'] }}</p>
                    @endif
                </div>
                <div class="rd-section-head__sort">
                    <a class="rd-btn rd-btn--outline rd-btn--sm" href="{{ route('draft.index', $username) }}">
                        {{ __('Drafts') }}
                    </a>
                </div>
            </div>

            <article class="rd-settings-card rd-draft-show">
                <div class="rd-draft-show__body">{!! nl2br(e($draft['body'] ?? '')) !!}</div>
            </article>
        </div>
    </div>
@endsection
