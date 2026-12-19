@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <div class="rd-auth-page">
            <section class="rd-auth-card" aria-labelledby="auth-title">
                <header class="rd-auth-card__head">
                    <span class="rd-auth-card__icon" aria-hidden="true"><x-rd.icon name="users" /></span>
                    <h1 class="rd-auth-card__title" id="auth-title">{{ __('Registration') }}</h1>
                </header>

                <form class="rd-auth-form" method="POST" action="{{ route('register') }}" aria-label="{{ __('Registration') }}">
                    @csrf
                    <input type="hidden" name="recaptcha_token" id="recaptcha_token">
                    <input type="hidden" name="action" value="registration">

                    <div class="rd-field">
                        <label for="username">{{ __('Username') }}</label>
                        <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus
                               @if ($errors->has('username')) aria-invalid="true" aria-describedby="username-error" @endif>
                        @if ($errors->has('username'))
                            <p class="rd-field__error" id="username-error" role="alert">{{ $errors->first('username') }}</p>
                        @endif
                    </div>

                    <div class="rd-field">
                        <label for="email">{{ __('E-Mail Address') }}</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required
                               @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                        @if ($errors->has('email'))
                            <p class="rd-field__error" id="email-error" role="alert">{{ $errors->first('email') }}</p>
                        @endif
                    </div>

                    <div class="rd-field">
                        <label for="password">{{ __('Password') }}</label>
                        <input id="password" type="password" name="password" required
                               @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                        @if ($errors->has('password'))
                            <p class="rd-field__error" id="password-error" role="alert">{{ $errors->first('password') }}</p>
                        @endif
                    </div>

                    <div class="rd-field">
                        <label for="password-confirm">{{ __('Confirm Password') }}</label>
                        <input id="password-confirm" type="password" name="password_confirmation" required>
                    </div>

                    <button type="submit" class="rd-btn rd-btn--solid rd-auth-submit">{{ __('Register') }}</button>

                    @if ($errors->has('recaptcha'))
                        <p class="rd-field__error" role="alert">{{ $errors->first('recaptcha') }}</p>
                    @endif
                </form>

                <p class="rd-auth-policy">
                    {{ __('Этот сайт защищён reCAPTCHA. Применяются') }}
                    <a href="https://policies.google.com/privacy" target="_blank" rel="noopener">{{ __('Политика конфиденциальности') }}</a>
                    {{ __('и') }}
                    <a href="https://policies.google.com/terms" target="_blank" rel="noopener">{{ __('Условия использования') }}</a>
                    {{ __('Google.') }}
                </p>

                <p class="rd-auth-links">
                    {{ __('Уже есть аккаунт?') }}
                    <a href="{{ route('login') }}">{{ __('Login') }}</a>
                </p>
            </section>
        </div>
    </div>
    <x-scripts.recaptcha />
@endsection
