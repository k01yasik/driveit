@extends('layouts.empty')

@section('content')
<div class="login-wrapper rounded">
    <div class="form-caption flex flex-h-center-all">
        <h3 class="line-height-1-2">{{ __('Verify Your Email Address') }}</h3>
    </div>
    @if (session('foreignVerificationLink'))
        <div class="alert alert-error" role="alert">
            Ссылка подтверждения выдана для другого аккаунта: сейчас вы вошли как
            <strong>{{ auth()->user()->username }}</strong> ({{ auth()->user()->email }}).
            Выйдите из этого аккаунта и войдите под тем, для которого пришло письмо,
            — либо откройте письмо в браузере, где нужный аккаунт уже открыт.
        </div>
    @endif
    @if (session('resent'))
        <div class="alert alert-success" role="alert">
            {{ __('A fresh verification link has been sent to your email address.') }}
        </div>
    @endif
    <p>{{ __('Before proceeding, please check your email for a verification link.') }}</p>
    <p class="verify-account">
        Подтверждение нужно для аккаунта {{ auth()->user()->username }} ({{ auth()->user()->email }}).
    </p>
    <p>{{ __('If you did not receive the email') }}.</p>
    <form method="POST" action="{{ route('verification.resend') }}">
        @csrf
        <button type="submit" class="button verify-link">{{ __('click here to request another') }}</button>
    </form>
    @if (session('foreignVerificationLink'))
        <form method="POST" action="{{ route('logout') }}" class="margin-top-2">
            @csrf
            <button type="submit" class="button">{{ __('Log out') }}</button>
        </form>
    @endif
</div>
@endsection
