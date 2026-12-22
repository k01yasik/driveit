@props([])
<footer class="rd-footer">
    {{-- «Подвал · фигурный вырез и дорога»: тёмная фигура с вырезом и машина на дороге --}}
    <img class="rd-footer__scene" src="/images/rd/svg/footer-landscape.svg" alt="" aria-hidden="true">
    <img class="rd-footer__car" src="/images/rd/svg/footer-car.svg" alt="" aria-hidden="true">

    @inject('siteSettings', 'App\Services\SettingsService')
    @php
        $footerTagline = (string) $siteSettings->get('site.footer_tagline', 'Сообщество автомобилистов');
        $contactEmail = (string) $siteSettings->get('site.contact_email', '') ?: (string) $siteSettings->get('general.site_email', '');
        $footerCopyright = (string) $siteSettings->get('site.footer_copyright', '');
        $footerNote = (string) $siteSettings->get('site.footer_note', '');
        $socialLinks = [
            ['name' => 'Telegram', 'url' => 'https://t.me/driveitwithme', 'icon' => 'telegram'],
            ['name' => 'ВКонтакте', 'url' => 'https://vk.com/driveitwithme', 'icon' => 'vk'],
            ['name' => 'YouTube', 'url' => 'https://www.youtube.com/@driveitwithme', 'icon' => 'youtube'],
        ];
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('social_links')) {
                $dbSocials = \App\SocialLink::query()->where('is_visible', true)->orderBy('sort_order')->orderBy('id')->get();
                if ($dbSocials->isNotEmpty()) {
                    $socialLinks = $dbSocials->map(fn ($s): array => ['name' => $s->name, 'url' => $s->url, 'icon' => $s->icon])->all();
                }
            }
        } catch (\Throwable) {
        }
        $socialMeta = [
            'telegram' => ['file' => 'social-telegram.svg', 'w' => 26, 'h' => 22],
            'vk' => ['file' => 'social-vk.svg', 'w' => 26, 'h' => 17],
            'youtube' => ['file' => 'social-youtube.svg', 'w' => 25, 'h' => 18],
        ];
    @endphp
    <div class="rd-container">
        <div class="rd-footer__brand">
            <a class="rd-logo" href="{{ route('page.home') }}">Drive<span>It</span></a>
            <small class="rd-footer__tagline">{{ $footerTagline }}</small>
        </div>

        <nav class="rd-footer__nav" aria-label="Разделы подвала">
            <a class="rd-footer__link" href="{{ route('page.about') }}">
                <img src="/images/rd/svg/icon-about.svg" alt="" aria-hidden="true" width="19" height="19">О проекте
            </a>
            <a class="rd-footer__link" href="{{ route('page.rules') }}">
                <img src="/images/rd/svg/icon-rules.svg" alt="" aria-hidden="true" width="19" height="19">Правила
            </a>
            <a class="rd-footer__link" href="mailto:{{ $contactEmail }}">
                <img src="/images/rd/svg/icon-feedback.svg" alt="" aria-hidden="true" width="19" height="19">Обратная связь
            </a>
        </nav>

        <div class="rd-footer__social">
            @foreach ($socialLinks as $social)
                @php $meta = $socialMeta[$social['icon']] ?? $socialMeta['telegram']; @endphp
                <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer nofollow" aria-label="{{ $social['name'] }}">
                    <img src="/images/rd/svg/{{ $meta['file'] }}" alt="" aria-hidden="true" width="{{ $meta['w'] }}" height="{{ $meta['h'] }}">
                </a>
            @endforeach
        </div>
        @if ($footerNote !== '' || $footerCopyright !== '')
            <div class="rd-footer__legal">
                @if ($footerNote !== '')<p>{{ $footerNote }}</p>@endif
                @if ($footerCopyright !== '')<small>{{ $footerCopyright }}</small>@endif
            </div>
        @endif
    </div>
</footer>
