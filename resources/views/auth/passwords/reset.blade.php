@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <div class="rd-auth-page">
            <section class="rd-auth-card" aria-labelledby="auth-title">
                <header class="rd-auth-card__head">
                    <span class="rd-auth-card__icon" aria-hidden="true"><x-rd.icon name="key" /></span>
                    <h1 class="rd-auth-card__title" id="auth-title">{{ __('Reset Password') }}</h1>
                    <p class="rd-auth-card__sub">{{ __('Придумайте новый пароль для аккаунта.') }}</p>
                </header>

                <form class="rd-auth-form" method="POST" action="{{ route('password.update') }}" aria-label="{{ __('Reset Password') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    @error('token')
                        <p class="rd-field__error" role="alert">{{ $message }}</p>
                    @enderror

                    <div class="rd-field">
                        <label for="email">{{ __('E-Mail Address') }}</label>
                        <input id="email" type="email" name="email" value="{{ $email ?? old('email') }}" required autofocus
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

                    <button type="submit" class="rd-btn rd-btn--solid rd-auth-submit">{{ __('Reset Password') }}</button>
                </form>

                <p class="rd-auth-links">
                    <a href="{{ route('login') }}">← {{ __('Login') }}</a>
                </p>
            </section>
        </div>
    </div>
@endsection
