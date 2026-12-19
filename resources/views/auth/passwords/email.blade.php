@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <div class="rd-auth-page">
            <section class="rd-auth-card" aria-labelledby="auth-title">
                <header class="rd-auth-card__head">
                    <span class="rd-auth-card__icon" aria-hidden="true"><x-rd.icon name="mail" /></span>
                    <h1 class="rd-auth-card__title" id="auth-title">{{ __('Reset Password') }}</h1>
                    <p class="rd-auth-card__sub">{{ __('Укажите почту аккаунта — пришлём ссылку для сброса пароля.') }}</p>
                </header>

                @if (session('status'))
                    <div class="rd-auth-alert rd-auth-alert--success" role="status">{{ session('status') }}</div>
                @endif

                <form class="rd-auth-form" method="POST" action="{{ route('password.email') }}" aria-label="{{ __('Reset Password') }}">
                    @csrf

                    <div class="rd-field">
                        <label for="email">{{ __('E-Mail Address') }}</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                               @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                        @if ($errors->has('email'))
                            <p class="rd-field__error" id="email-error" role="alert">{{ $errors->first('email') }}</p>
                        @endif
                    </div>

                    <button type="submit" class="rd-btn rd-btn--solid rd-auth-submit">{{ __('Send Password Reset Link') }}</button>
                </form>

                <p class="rd-auth-links">
                    <a href="{{ route('login') }}">← {{ __('Login') }}</a>
                </p>
            </section>
        </div>
    </div>
@endsection
