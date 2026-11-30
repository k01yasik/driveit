@if (request()->getHost() === 'driveit.site')
    <script>
        (function (m, e, t, r, i, k, a) {
            m[i] = m[i] || function () { (m[i].a = m[i].a || []).push(arguments); };
            m[i].l = Date.now();
            for (var j = 0; j < document.scripts.length; j++) {
                if (document.scripts[j].src === r) { return; }
            }
            k = e.createElement(t);
            a = e.getElementsByTagName(t)[0];
            k.async = true;
            k.src = r;
            a.parentNode.insertBefore(k, a);
        })(window, document, 'script', 'https://mc.yandex.ru/metrika/tag.js?id=114788977', 'ym');
        ym(114788977, 'init', {ssr: true, clickmap: true, accurateTrackBounce: true, trackLinks: true});
    </script>
    <noscript><div><img src="https://mc.yandex.ru/watch/114788977" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
@endif
