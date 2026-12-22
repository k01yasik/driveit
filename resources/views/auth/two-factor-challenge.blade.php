@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <div class="rd-auth-page">
            <section class="rd-auth-card" aria-labelledby="two-factor-title">
                <header class="rd-auth-card__head">
                    <h1 class="rd-auth-card__title" id="two-factor-title">Подтверждение входа</h1>
                </header>
                <p>Введите код из приложения-аутентификатора или резервный код.</p>
                <form class="rd-auth-form" method="POST" action="{{ route('two-factor.challenge.verify') }}">
                    @csrf
                    <div class="rd-field">
                        <label for="code">Код подтверждения</label>
                        <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" required autofocus>
                        @if ($errors->has('code'))
                            <p class="rd-field__error" role="alert">{{ $errors->first('code') }}</p>
                        @endif
                    </div>
                    <button type="submit" class="rd-btn rd-btn--solid rd-auth-submit">Подтвердить</button>
                </form>
                <form method="POST" action="{{ route('two-factor.cancel') }}">
                    @csrf
                    <button type="submit" class="rd-btn rd-auth-link">Отменить вход</button>
                </form>
            </section>
        </div>
    </div>
@endsection
