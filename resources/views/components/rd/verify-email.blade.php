@props([])
<section class="rd-panel">
    <div class="rd-verify">
        <span class="rd-verify__icon"><x-rd.icon name="mail" /></span>
        <div>
            <strong>Подтвердите почту</strong>
            <p>Подтвердите адрес электронной почты, чтобы создавать посты.</p>
            <a class="rd-btn rd-btn--solid rd-btn--sm" href="{{ route('verification.notice') }}">Подтвердить почту</a>
        </div>
        <svg class="rd-verify__art" viewBox="0 0 78 62" aria-hidden="true">
            <g stroke="#f26a21" stroke-width="2.4" stroke-linecap="round" fill="none">
                <path d="M60 12 68 6" /><path d="M64 24 74 22" /><path d="M58 34 66 41" />
            </g>
            <path d="M10 20h42a4 4 0 0 1 4 4v24a4 4 0 0 1-4 4H10a4 4 0 0 1-4-4V24a4 4 0 0 1 4-4z" fill="#f3edff" stroke="#6c3fbf" stroke-width="2" />
            <path d="m6 24 25 17 25-17" fill="none" stroke="#6c3fbf" stroke-width="2" />
            <path d="M22 38h16" stroke="#6c3fbf" stroke-width="2" stroke-linecap="round" />
        </svg>
    </div>
</section>
