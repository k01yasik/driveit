<!DOCTYPE html>
<html lang="ru">
<head>
    <meta name="msapplication-TileColor" content="#ffffff">
    <meta name="msapplication-TileImage" content="/ms-icon-144x144.png">
    <meta name="theme-color" content="#ffffff">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="yandex-verification" content="2b915c6348ef147d" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-seo.index :title="$seo['title']" :description="$seo['description']" :image="$seo['image']" :url="url()->current()" :type="$seo['type']"/>
    <link rel="amphtml" href="{{ route('amp.show', ['slug' => $post['slug']]) }}">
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
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    {{-- Шрифт грузим фоном: недоступный fonts.googleapis.com не должен блокировать отрисовку. --}}
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap"></noscript>
    <link rel="preconnect" href="https://www.googletagmanager.com">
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
    <x-schema.post :username="$post['user']['username']" :postname="$post['name']" :description="$post['description']"
    :image="$post['image_path']" :slug="$post['slug']" :published="$post['published_at_iso'] ?? null" :updated="$post['updated_at']" />
    <x-schema.post-breadcrumbs />
</head>
<body>
    <x-noscript.googletag-noscript/>
    <x-noscript.yandex-noscript/>
    <div class="header">
        <x-rd.header />
        <x-hero />
    </div>
    <div class="main">
        <div class="container">
            <div class="row">
                <div class="col s12 m12 l9">
                    <main>
                        @yield('content')
                    </main>
                </div>
                <div class="col s12 m12 l3">
                    <aside>
                        <x-ads />
                    </aside>
                </div>
            </div>
        </div>
    </div>
    <footer>
        <x-footer />
    </footer>
    <x-backbutton />
</body>
</html>