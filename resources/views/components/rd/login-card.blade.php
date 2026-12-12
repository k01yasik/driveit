@props([])
<section class="rd-panel">
    <div class="rd-panel__cover">
        <svg viewBox="0 0 336 82" preserveAspectRatio="none" aria-hidden="true">
            <path fill="rgba(255,255,255,.10)" d="M0 82V46l44-22 32 20 34-26 40 30 30-16 36 22 34-18 30 16 26-12v42z" />
        </svg>
    </div>
    <div class="rd-panel__body" style="padding-top:18px">
        <div class="rd-panel__id">
            <strong>Вы не вошли</strong>
            <span>Войдите, чтобы вести бортжурнал, публиковать посты и комментировать.</span>
        </div>
        <div class="rd-hero__actions" style="margin-top:16px">
            <a class="rd-btn rd-btn--solid rd-btn--sm" href="{{ route('login') }}">Войти</a>
            <a class="rd-btn rd-btn--soft rd-btn--sm" href="{{ route('register') }}">Регистрация</a>
        </div>
    </div>
</section>
