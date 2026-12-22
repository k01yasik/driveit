@props([])
<footer class="rd-footer">
    {{-- «Подвал · фигурный вырез и дорога»: тёмная фигура с вырезом и машина на дороге --}}
    <img class="rd-footer__scene" src="/images/rd/svg/footer-landscape.svg" alt="" aria-hidden="true">
    <img class="rd-footer__car" src="/images/rd/svg/footer-car.svg" alt="" aria-hidden="true">

    <div class="rd-container">
        <div class="rd-footer__brand">
            <a class="rd-logo" href="{{ route('page.home') }}">Drive<span>It</span></a>
            <small class="rd-footer__tagline">Сообщество автомобилистов</small>
        </div>

        <nav class="rd-footer__nav" aria-label="Разделы подвала">
            <a class="rd-footer__link" href="{{ route('page.about') }}">
                <img src="/images/rd/svg/icon-about.svg" alt="" aria-hidden="true" width="19" height="19">О проекте
            </a>
            <a class="rd-footer__link" href="{{ route('page.rules') }}">
                <img src="/images/rd/svg/icon-rules.svg" alt="" aria-hidden="true" width="19" height="19">Правила
            </a>
            <a class="rd-footer__link" href="mailto:{{ app(\App\Services\SettingsService::class)->get('general.site_email') }}">
                <img src="/images/rd/svg/icon-feedback.svg" alt="" aria-hidden="true" width="19" height="19">Обратная связь
            </a>
        </nav>

        <div class="rd-footer__social">
            <a href="https://t.me/driveitwithme" target="_blank" rel="noopener noreferrer nofollow" aria-label="Telegram">
                <img src="/images/rd/svg/social-telegram.svg" alt="" aria-hidden="true" width="26" height="22">
            </a>
            <a href="https://vk.com/driveitwithme" target="_blank" rel="noopener noreferrer nofollow" aria-label="ВКонтакте">
                <img src="/images/rd/svg/social-vk.svg" alt="" aria-hidden="true" width="26" height="17">
            </a>
            <a href="https://www.youtube.com/@driveitwithme" target="_blank" rel="noopener noreferrer nofollow" aria-label="YouTube">
                <img src="/images/rd/svg/social-youtube.svg" alt="" aria-hidden="true" width="25" height="18">
            </a>
        </div>
    </div>
</footer>
