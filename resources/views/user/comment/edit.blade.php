@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <div class="rd-post-page rd-comment-edit">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('page.home') }}">Главная</a>
                <span aria-hidden="true">/</span>
                <a href="{{ $back }}">К записи</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Редактирование комментария</span>
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>Редактирование комментария</h1>
                    <p class="rd-section-head__sub">После сохранения комментарий снова попадёт на модерацию.</p>
                </div>
            </div>

            <x-comment-edit-form :comment="$comment" :action="$action" :back="$back" />
        </div>
    </div>
@endsection
