@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <div class="rd-auth-page">
            <section class="rd-auth-card rd-auth-card--verify" aria-labelledby="auth-title">
                <span class="rd-auth-verify__art" aria-hidden="true">
                    <img src="/images/rd/svg/art-envelope.svg" alt="" width="94" height="78">
                </span>

                <header class="rd-auth-card__head">
                    <span class="rd-auth-card__icon" aria-hidden="true"><x-rd.icon name="mail" /></span>
                    <h1 class="rd-auth-card__title" id="auth-title">{{ __('Подтвердите почту') }}</h1>
                </header>

                @if (session('foreignVerificationLink'))
                    <div class="rd-auth-alert rd-auth-alert--error" role="alert">
                        Ссылка подтверждения выдана для другого аккаунта: сейчас вы вошли как
                        <strong>{{ auth()->user()->username }}</strong> ({{ auth()->user()->email }}).
                        Выйдите из этого аккаунта и войдите под тем, для которого пришло письмо,
                        — либо откройте письмо в браузере, где нужный аккаунт уже открыт.
                    </div>
                @endif

                @if (session('resent'))
                    <div class="rd-auth-alert rd-auth-alert--success" role="status">
                        {{ __('A fresh verification link has been sent to your email address.') }}
                    </div>
                @endif

                <p class="rd-auth-verify__text">{{ __('Before proceeding, please check your email for a verification link.') }}</p>
                <p class="rd-auth-verify__account">
                    Подтверждение нужно для аккаунта <strong>{{ auth()->user()->username }}</strong> ({{ auth()->user()->email }}).
                </p>
                <p class="rd-auth-verify__hint">{{ __('Если письмо не пришло — запросите его ещё раз.') }}</p>

                <form class="rd-auth-form" method="POST" action="{{ route('verification.resend') }}">
                    @csrf
                    <button type="submit" class="rd-btn rd-btn--solid rd-auth-submit">{{ __('Отправить письмо ещё раз') }}</button>
                </form>

                @if (session('foreignVerificationLink'))
                    <form class="rd-auth-form" method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rd-btn rd-btn--outline rd-auth-submit">{{ __('Log out') }}</button>
                    </form>
                @endif
            </section>
        </div>
    </div>
@endsection
