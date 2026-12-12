@props([])
<section class="rd-panel rd-panel--login">
    <div class="rd-panel__cover" aria-hidden="true"></div>
    <div class="rd-panel__body">
        <div class="rd-panel__id">
            <strong>Вы не вошли</strong>
            <span>Войдите, чтобы вести бортжурнал, публиковать посты и комментировать.</span>
        </div>
        <div class="rd-actions">
            <a class="rd-btn rd-btn--solid rd-btn--sm" href="{{ route('login') }}">Войти</a>
            <a class="rd-btn rd-btn--ghost rd-btn--sm" href="{{ route('register') }}">Регистрация</a>
        </div>
    </div>
</section>
