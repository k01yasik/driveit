@props([])
{{-- «Подтвердите почту» по макету: иконка конверта, текст и кнопка --}}
<section class="rd-verify">
    <span class="rd-verify__icon"><x-rd.icon name="mail" /></span>
    <h2 class="rd-verify__title">Подтвердите почту</h2>
    <p class="rd-verify__text">Подтвердите адрес электронной почты, чтобы создавать посты.</p>
    <a class="rd-btn rd-btn--solid rd-btn--sm rd-verify__btn" href="{{ route('verification.notice') }}">Подтвердить почту</a>
    <span class="rd-verify__art" aria-hidden="true">
        <img src="/images/rd/svg/art-envelope.svg" alt="" width="94" height="78">
    </span>
</section>
