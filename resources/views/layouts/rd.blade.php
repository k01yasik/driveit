<!DOCTYPE html>
<html lang="ru">
    <head>
        <meta name="msapplication-TileColor" content="#2a1b4d">
        <meta name="msapplication-TileImage" content="/ms-icon-144x144.png">
        <meta name="theme-color" content="#2a1b4d">
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="yandex-verification" content="2b915c6348ef147d" />
        <x-seo.index :title="$seo['title']" :description="$seo['description']" :url="url()->current()" />
        <link rel="apple-touch-icon" sizes="57x57" href="/apple-icon-57x57.png">
        <link rel="apple-touch-icon" sizes="60x60" href="/apple-icon-60x60.png">
        <link rel="apple-touch-icon" sizes="72x72" href="/apple-icon-72x72.png">
        <link rel="apple-touch-icon" sizes="76x76" href="/apple-icon-76x76.png">
        <link rel="apple-touch-icon" sizes="114x114" href="/apple-icon-114x114.png">
        <link rel="apple-touch-icon" sizes="120x120" href="/apple-icon-120x120.png">
        <link rel="apple-touch-icon" sizes="144x144" href="/apple-icon-144x144.png">
        <link rel="apple-touch-icon" sizes="152x152" href="/apple-icon-152x152.png">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-icon-180x180.png">
        <link rel="icon" type="image/png" sizes="192x192"  href="/android-icon-192x192.png">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="96x96" href="/favicon-96x96.png">
        <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
        <link rel="manifest" href="/manifest.json">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="preconnect" href="https://www.googletagmanager.com">
        {{-- Шрифт грузим фоном: недоступный fonts.googleapis.com не должен блокировать отрисовку. --}}
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" media="print" onload="this.media='all'">
        <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap"></noscript>
        <link rel="preload" as="image" href="/images/rd/photo/hero-sunset.webp" fetchpriority="high">
        @vite(['resources/assets/sass/app.scss', 'resources/assets/js/app.ts'])
        @if (config('analytics.gtm_id'))
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
                    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
                j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
                'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
            })(window,document,'script','dataLayer','{{ config('analytics.gtm_id') }}');
        </script>
        @endif
        <x-schema />
    </head>
    <body class="rd-page">
        <a class="rd-skip" href="#latest-posts">К последним записям</a>
        <x-noscript.googletag-noscript />
        <x-noscript.yandex-noscript />

        <x-rd.header :active="$active ?? 'home'" />
        <x-rd.hero />

        {{-- «Фигурная граница»: волнистый разделитель между первым экраном и содержимым --}}
        <svg class="rd-figure" viewBox="0 0 1200 64" preserveAspectRatio="none" aria-hidden="true">
            <path fill="#a49ab6" d="M0 24C90-5 160 36 260 30S450 0 565 11 745 62 870 33 1030 50 1200 0V64H0Z" />
            <path fill="#fbf6f4" d="M0 37C105-11 184 45 298 38S497 5 610 18 777 51 881 35 1030 60 1200 12V64H0Z" />
            <path fill="#ffb34e" d="M432 31C490 17 536 15 582 19 525 19 478 25 432 31Z" />
        </svg>

        <main class="rd-content" id="latest-posts" tabindex="-1">
            @yield('content')
        </main>

        <x-rd.footer />
        <x-backbutton />
    </body>
</html>
