@extends('layouts.admin')

@section('admin-title', 'SEO · Карта сайта')

@section('content')
    <section class="admin-card admin-seo-card">
        @include('admin.seo._tabs')

        <div class="admin-grid admin-grid--split">
            <section class="admin-settings-group">
                <div class="admin-settings-group__head">
                    <h2 class="admin-settings-group__title">Состав карты сайта</h2>
                </div>

                <form method="POST" action="{{ route('admin.seo.sitemap.update') }}">
                    @csrf
                    <div class="admin-switch-row">
                        <div class="admin-switch-row__text"><span class="admin-switch-row__label">Публикации ({{ $counts['posts'] }} + страниц пагинации: {{ $counts['post_pages'] }})</span></div>
                        <x-admin.switch name="seo_sitemap_posts" :checked="(bool) $values['seo.sitemap_posts']" label="Публикации"/>
                    </div>
                    <div class="admin-switch-row">
                        <div class="admin-switch-row__text"><span class="admin-switch-row__label">Категории ({{ $counts['categories'] }})</span></div>
                        <x-admin.switch name="seo_sitemap_categories" :checked="(bool) $values['seo.sitemap_categories']" label="Категории"/>
                    </div>
                    <div class="admin-switch-row">
                        <div class="admin-switch-row__text"><span class="admin-switch-row__label">Служебные страницы ({{ $counts['static'] }})</span></div>
                        <x-admin.switch name="seo_sitemap_static" :checked="(bool) $values['seo.sitemap_static']" label="Служебные страницы"/>
                    </div>
                    <div class="admin-settings-actions">
                        <button type="submit" class="admin-btn admin-btn--primary">
                            <x-admin.icon name="check" :size="18"/>Сохранить состав
                        </button>
                    </div>
                </form>
            </section>

            <section class="admin-settings-group">
                <div class="admin-settings-group__head">
                    <h2 class="admin-settings-group__title">Проверка</h2>
                </div>
                <dl class="admin-kv">
                    <div class="admin-kv__row"><dt>Адрес</dt><dd><a class="admin-cell-link" href="{{ $sitemapUrl }}" target="_blank" rel="noopener">{{ $sitemapUrl }}</a></dd></div>
                    <div class="admin-kv__row"><dt>Всего URL</dt><dd>{{ $counts['total'] }}</dd></div>
                    <div class="admin-kv__row"><dt>Последнее обновление записей</dt><dd>{{ $lastModified ?? '—' }}</dd></div>
                </dl>
                <div class="admin-settings-actions">
                    <form method="POST" action="{{ route('admin.seo.sitemap.check') }}">
                        @csrf
                        <button type="submit" class="admin-btn admin-btn--secondary">
                            <x-admin.icon name="scan" :size="18"/>Проверить доступность
                        </button>
                    </form>
                </div>
            </section>
        </div>
    </section>
@endsection
