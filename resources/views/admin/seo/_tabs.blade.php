@php
    $seoTabs = [
        ['label' => 'Страницы', 'href' => route('admin.seo'), 'active' => request()->routeIs('admin.seo'), 'count' => $pagesCount ?? null],
        ['label' => 'Шаблоны', 'href' => route('admin.seo.templates'), 'active' => request()->routeIs('admin.seo.templates')],
        ['label' => 'Редиректы', 'href' => route('admin.seo.redirects'), 'active' => request()->routeIs('admin.seo.redirects')],
        ['label' => 'Карта сайта', 'href' => route('admin.seo.sitemap'), 'active' => request()->routeIs('admin.seo.sitemap')],
        ['label' => 'robots.txt', 'href' => route('admin.seo.robots'), 'active' => request()->routeIs('admin.seo.robots')],
    ];
@endphp
<x-admin.tabs :tabs="$seoTabs" label="Разделы SEO"/>
