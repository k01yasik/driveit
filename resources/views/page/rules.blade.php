@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <article class="rd-static-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('page.home') }}">Главная</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Правила ресурса</span>
            </nav>

            <header class="rd-static-page__head">
                <h1>Правила ресурса</h1>
            </header>

            <div class="rd-static-page__card">
                <div class="rd-static-page__prose">
                    <ul>
                        <li>Запрещено в любой форме рекламировать другие ресурсы сети.</li>
                        <li>Комментарии к статьям должны быть содержательными и относиться к теме статьи.</li>
                        <li>При общении в комментариях необходимо соблюдать правила русского языка.</li>
                        <li>Нельзя ни в какой мере оскорблять других пользователей ресурса.</li>
                        <li>Запрещены любые рассуждения о политике.</li>
                        <li>Все комментарии модерируются. Если комментарий не будет соответствовать принятым правилам, то он будет удален администрацией.</li>
                    </ul>
                </div>
            </div>
        </article>
    </div>
@endsection
