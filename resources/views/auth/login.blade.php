@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <div class="rd-auth-page">
            <section class="rd-auth-card" aria-labelledby="auth-title">
                <header class="rd-auth-card__head">
                    <span class="rd-auth-card__icon" aria-hidden="true"><x-rd.icon name="key" /></span>
                    <h1 class="rd-auth-card__title" id="auth-title">{{ __('Login') }}</h1>
                </header>

                <form class="rd-auth-form" method="POST" action="{{ route('login') }}" aria-label="{{ __('Login') }}">
                    @csrf
                    <input type="hidden" name="recaptcha_token" id="recaptcha_token">

                    <div class="rd-field">
                        <label for="username">{{ __('Username') }}</label>
                        <input id="username" type="text" name="username" value="{{ old('username') }}"
                               placeholder="{{ __('Username') }}" required autofocus
                               @if ($errors->has('username')) aria-invalid="true" aria-describedby="username-error" @endif>
                        @if ($errors->has('username'))
                            <p class="rd-field__error" id="username-error" role="alert">{{ $errors->first('username') }}</p>
                        @endif
                    </div>

                    <div class="rd-field">
                        <label for="password">{{ __('Password') }}</label>
                        <input id="password" type="password" name="password" placeholder="{{ __('Password') }}" required
                               @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                        @if ($errors->has('password'))
                            <p class="rd-field__error" id="password-error" role="alert">{{ $errors->first('password') }}</p>
                        @endif
                    </div>

                    <div class="rd-auth-row">
                        <label class="rd-auth-check" for="remember">
                            <input type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
                            <span>{{ __('Remember Me') }}</span>
                        </label>
                        <a class="rd-auth-link" href="{{ route('password.request') }}">{{ __('Forgot Your Password?') }}</a>
                    </div>

                    <button type="submit" class="rd-btn rd-btn--solid rd-auth-submit">{{ __('Login') }}</button>
                </form>

                <p class="rd-auth-divider"><span>{{ __('или') }}</span></p>

                <div class="rd-auth-socials">
                    <a class="rd-btn rd-auth-social" href="{{ route('login.facebook') }}" name="facebook">
                        <x-rd.icon name="facebook" /> {{ __('Войти через Facebook') }}
                    </a>
                    <a class="rd-btn rd-auth-social" href="{{ route('login.google') }}" name="google">
                        <x-rd.icon name="google" /> {{ __('Войти через Google') }}
                    </a>
                </div>

                <p class="rd-auth-links">
                    {{ __('Нет аккаунта?') }}
                    <a href="{{ route('register') }}">{{ __('Registration') }}</a>
                </p>
            </section>
        </div>
    </div>
    <x-scripts.recaptcha action="login" />
@endsection
