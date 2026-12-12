@props([])
<footer class="rd-footer">
    <svg class="rd-footer__road" viewBox="0 0 1440 30" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 24h1440" stroke="currentColor" stroke-width="3" stroke-dasharray="18 14" fill="none" />
    </svg>

    <div class="rd-container">
        <div class="rd-footer__top">
            <div class="rd-footer__brand">
                <a class="rd-logo" href="{{ route('page.home') }}">Drive<span>It</span></a>
                <small>Сообщество автомобилистов</small>
            </div>

            <nav class="rd-footer__nav" aria-label="Разделы подвала">
                <a href="{{ route('page.about') }}"><x-rd.icon name="info" />О проекте</a>
                <a href="{{ route('page.rules') }}"><x-rd.icon name="doc" />Правила</a>
                <a href="{{ route('posts.views') }}"><x-rd.icon name="star" />Лучшие статьи</a>
            </nav>

            <div class="rd-footer__social">
                <a href="https://vk.com/driveitwithme" target="_blank" rel="noopener noreferrer nofollow" aria-label="ВКонтакте"><x-rd.icon name="vk" /></a>
                <a href="https://www.facebook.com/groups/745210485639351/" target="_blank" rel="noopener noreferrer nofollow" aria-label="Facebook"><x-rd.icon name="facebook" /></a>
                <a href="https://twitter.com/driveitwithme" target="_blank" rel="noopener noreferrer nofollow" aria-label="Twitter"><x-rd.icon name="twitter" /></a>
            </div>
        </div>

        <div class="rd-footer__bottom">
            <span>{{ \Illuminate\Support\Carbon::now()->year }} — {{ config('drive.APP_NAME') }}. Все права защищены.</span>
        </div>
    </div>
</footer>
