@props([])
<footer class="rd-footer">
    {{-- волнистая граница и пейзаж: горы, ёлки, солнце, пунктирная дорога с машинкой --}}
    <svg class="rd-footer__scene" viewBox="0 0 1440 150" preserveAspectRatio="none" aria-hidden="true">
        <path fill="rgba(255,255,255,.05)" d="M0 150V74l130-34 100 30 120-38 140 36 130-30 150 38 130-30 140 34 130-30 130 28 130-26v48z" />
        <path fill="rgba(0,0,0,.18)" d="M0 150V100l150-28 130 26 140-32 160 34 140-28 160 34 150-28 140 30 130-24 120 26v40z" />
        <g fill="rgba(0,0,0,.3)">
            <path d="M108 150V104l16-20 16 20v46z" /><path d="M144 150V112l12-15 12 15v38z" />
            <path d="M700 150V108l14-18 14 18v42z" /><path d="M1180 150V104l16-20 16 20v46z" />
        </g>
        <circle cx="252" cy="76" r="30" fill="rgba(242,106,33,.45)" />
        <path d="M0 132c140-10 220 12 340-2s200-16 320-2 220 14 340 0 260-12 440 6" fill="none"
              stroke="rgba(255,255,255,.45)" stroke-width="3" stroke-dasharray="20 16" />
        <g fill="rgba(255,255,255,.7)">
            <path d="M694 134h32v10h-32z" /><path d="M703 126h15v8h-15z" />
            <circle cx="703" cy="146" r="3.6" /><circle cx="719" cy="146" r="3.6" />
        </g>
        <path fill="#f6f3ef" d="M0 0h1440v28c-150 16-250-14-390-6s-230 22-370 12-240-20-370-8S130 42 0 32z" />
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
                <a href="https://vk.com/driveitwithme" target="_blank" rel="noopener noreferrer nofollow"><x-rd.icon name="comment" />Обратная связь</a>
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
