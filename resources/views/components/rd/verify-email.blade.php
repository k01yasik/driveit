@props([])
<section class="rd-panel">
    <div class="rd-verify">
        <span class="rd-verify__icon"><x-rd.icon name="mail" /></span>
        <div>
            <strong>Подтвердите почту</strong>
            <p>Подтвердите адрес электронной почты, чтобы создавать посты.</p>
            <a class="rd-btn rd-btn--solid rd-btn--sm" href="{{ route('verification.notice') }}">Подтвердить почту</a>
        </div>
    </div>
</section>
