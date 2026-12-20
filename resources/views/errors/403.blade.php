@extends('layouts.rd', ['hideHero' => true])

@php
    $seo = [
        'title' => __('Error 403'),
        'description' => 'Доступ к этой странице закрыт.',
    ];
@endphp

@section('content')
    <div class="rd-container">
        <section class="rd-error-page" aria-labelledby="error-title">
            <p class="rd-error-page__code" aria-hidden="true">403</p>
            <h1 class="rd-error-page__title" id="error-title">Доступ к этой странице закрыт</h1>
            <p class="rd-error-page__text">Обычно причина одна из трёх:</p>
            <ul class="rd-error-page__list">
                <li>страница принадлежит другому пользователю — профиль, настройки и сообщения открыты только владельцу;</li>
                <li>вы открыли ссылку из письма в браузере, где авторизован другой аккаунт (в письме подтверждения почты ссылка привязана к конкретному аккаунту);</li>
                <li>аккаунт заблокирован администратором.</li>
            </ul>
            <div class="rd-error-page__actions">
                <a class="rd-btn rd-btn--primary" href="{{ route('verification.notice') }}">Подтвердить почту</a>
                <a class="rd-btn rd-btn--outline" href="{{ route('page.home') }}">На главную</a>
            </div>
        </section>
    </div>
@endsection
