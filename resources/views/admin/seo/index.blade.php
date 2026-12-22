@extends('layouts.admin')

@section('admin-title', 'SEO')

@section('admin-actions')
    <form method="POST" action="{{ route('admin.seo.check') }}">
        @csrf
        <button type="submit" class="admin-btn admin-btn--secondary">
            <x-admin.icon name="scan" :size="20"/>
            Проверить сайт
        </button>
    </form>
    <a class="admin-btn admin-btn--primary" href="{{ route('seo.create') }}">
        <x-admin.icon name="plus" :size="20"/>
        Создать SEO-запись
    </a>
@endsection

@section('content')
    <section class="admin-card admin-seo-card">
        @include('admin.seo._tabs', ['pagesCount' => $seoTotal ?? count($allSeo)])

        @if (session('seo_check'))
            @php $check = session('seo_check'); @endphp
            <div class="admin-empty-cell admin-seo-check" role="status">
                <strong>Результаты проверки:</strong> проверено {{ $check['checked'] }}, ошибок — {{ $check['errors'] }}.
                @if (! empty($check['items']))
                    <ul class="admin-history">
                        @foreach ($check['items'] as $issue)
                            <li class="admin-history__item">{{ $issue }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif


        <form class="admin-filters admin-seo-filters" method="GET" action="{{ route('admin.seo') }}" role="search" aria-label="Фильтры SEO">
            <label class="admin-search admin-seo-search">
                <x-admin.icon name="search" :size="20"/>
                <input type="search" name="q" value="{{ $q }}" placeholder="Поиск по названию или URL" aria-label="Поиск по названию или URL">
            </label>

            <div class="admin-select">
                <select name="type" aria-label="Все типы страниц" onchange="this.form.submit()">
                    <option value="">Все типы страниц</option>
                    <option value="home" @selected($type === 'home')>Главная</option>
                    <option value="content" @selected($type === 'content')>Публикации</option>
                    <option value="service" @selected($type === 'service')>Служебные</option>
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </div>

            <div class="admin-select">
                <select name="indexation" aria-label="Индексация" onchange="this.form.submit()">
                    <option value="">Индексация</option>
                    <option value="allowed" @selected($indexation === 'allowed')>Разрешена</option>
                    <option value="denied" @selected($indexation === 'denied')>Запрещена</option>
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </div>

            @if ($errorsOnly)
                <input type="hidden" name="errors" value="1">
            @endif
            <button type="submit" class="admin-btn admin-btn--secondary">Фильтры</button>

            <a class="admin-btn admin-btn--secondary admin-seo-errors-btn" href="{{ $errorsUrl }}">
                <x-admin.icon name="alert-triangle" :size="20"/>
                С ошибками
                <span class="admin-seo-errors-count">{{ $seoErrors }}</span>
            </a>
            @if ($hasFilters)
                <a class="admin-btn admin-btn--secondary" href="{{ $resetUrl }}">Сбросить</a>
            @endif
        </form>

        <div class="admin-table-wrap">
            <table class="admin-table admin-table--detailed admin-seo-table">
                <thead>
                    <tr>
                        <th scope="col" class="admin-seo-table__check">
                            <input type="checkbox" class="admin-check" aria-label="Выбрать все страницы">
                        </th>
                        <th scope="col">Страница</th>
                        <th scope="col">Title и Description</th>
                        <th scope="col">Индексация</th>
                        <th scope="col">Метатеги</th>
                        <th scope="col" class="admin-table__actions"><span class="admin-sr-only">Действия</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($seoRows as $row)
                        <tr>
                            <td class="admin-seo-table__check">
                                <input type="checkbox" class="admin-check" aria-label="Выбрать страницу {{ $row['name'] }}">
                            </td>
                            <td>
                                <div class="admin-cell-main admin-seo-page">
                                    @if ($row['thumb'])
                                        <img class="admin-thumb admin-seo-thumb" src="{{ asset($row['thumb']) }}" width="142" height="66" alt="">
                                    @else
                                        <span class="admin-thumb admin-seo-thumb admin-seo-thumb--empty" aria-hidden="true">
                                            <x-admin.icon name="search" :size="26"/>
                                        </span>
                                    @endif
                                    <div class="admin-cell-text">
                                        <span class="admin-cell-title">{{ $row['name'] }}</span>
                                        @if ($row['path'] !== null)
                                            <span class="admin-cell-meta">{{ $row['path'] }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="admin-seo-meta">
                                    <a class="admin-cell-link admin-seo-title" href="{{ route('seo.show', $row['id']) }}">{{ $row['title'] }}</a>
                                    @if ($row['has_description'])
                                        <span class="admin-cell-meta">{{ $row['description'] }}</span>
                                    @else
                                        <span class="admin-cell-meta admin-seo-missing">Описание не задано</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($row['indexation_allowed'])
                                    <span class="admin-seo-index admin-seo-index--on">
                                        <x-admin.icon name="check-circle" :size="18"/>
                                        Разрешена
                                    </span>
                                @else
                                    <span class="admin-seo-index admin-seo-index--off">
                                        <x-admin.icon name="x-circle" :size="18"/>
                                        Запрещена
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if ($row['meta_status'] === 'no_title')
                                    <x-admin.badge tone="warning">Нет Title</x-admin.badge>
                                @elseif ($row['meta_status'] === 'no_description')
                                    <x-admin.badge tone="warning">Нет описания</x-admin.badge>
                                @elseif ($row['meta_status'] === 'duplicate')
                                    <x-admin.badge tone="danger">Дубль Title</x-admin.badge>
                                @else
                                    <x-admin.badge tone="success">Заполнены</x-admin.badge>
                                @endif
                            </td>
                            <td class="admin-table__actions">
                                <div class="admin-table__actions-inner">
                                    <a class="admin-icon-btn" href="{{ route('seo.edit', $row['id']) }}" aria-label="Редактировать страницу {{ $row['name'] }}">
                                        <x-admin.icon name="pencil" :size="20"/>
                                    </a>
                                    <details class="admin-menu">
                                        <summary aria-label="Действия со страницей {{ $row['name'] }}">
                                            <x-admin.icon name="more-horizontal" :size="20"/>
                                        </summary>
                                        <div class="admin-menu__panel">
                                            <a class="admin-menu__item" href="{{ route('seo.show', $row['id']) }}">
                                                <x-admin.icon name="eye" :size="18"/>
                                                Просмотр
                                            </a>
                                        </div>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="admin-empty">
                                    <p class="admin-empty__title">SEO-записей пока нет</p>
                                    <p class="admin-empty__text">Создайте первую запись, чтобы задать метатеги для страницы.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (($seoTotal ?? count($seoRows)) > 0)
            <x-admin.pagination
                :from="($seoPage - 1) * 6 + 1"
                :to="min($seoTotal, $seoPage * 6)"
                :total="$seoTotal"
                :current="$seoPage"
                :last="$seoLastPage"
                :url-pattern="$pageUrlPattern"
                :urls="[1 => $firstPageUrl ?? route('admin.seo')]"
            />
        @endif
    </section>
@endsection