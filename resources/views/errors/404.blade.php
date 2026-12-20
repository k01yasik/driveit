@extends('layouts.rd', ['hideHero' => true])

@php
    $seo = [
        'title' => __('Error 404'),
        'description' => __('The page you are viewing does not exist.'),
    ];
@endphp

@section('content')
    <div class="rd-container">
        <section class="rd-error-page" aria-labelledby="error-title">
            <p class="rd-error-page__code" aria-hidden="true">404</p>
            <h1 class="rd-error-page__title" id="error-title">{{ __('Error 404') }}</h1>
            <p class="rd-error-page__text">{{ __('The page you are viewing does not exist.') }}</p>
            <div class="rd-error-page__actions">
                <a class="rd-btn rd-btn--primary" href="{{ route('page.home') }}">На главную</a>
                <a class="rd-btn rd-btn--outline" href="{{ route('posts.index') }}">Читать посты</a>
            </div>
        </section>
    </div>
@endsection
