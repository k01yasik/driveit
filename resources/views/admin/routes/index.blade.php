@extends('layouts.admin')

@section('admin-title', 'Маршруты')

@section('admin-actions')
    <a class="admin-btn admin-btn--primary" href="{{ route('admin.routes.create') }}">
        <x-admin.icon name="plus" :size="20"/>Создать маршрут
    </a>
@endsection

@section('content')
    <section class="admin-card admin-content-card">
        <x-admin.tabs :tabs="$tabs" label="Статусы маршрутов">
            <div class="admin-content-view-toggle" role="group" aria-label="Вид списка">
                <button type="button" class="admin-content-view-toggle__btn is-active" data-routes-view="list" aria-label="Список" aria-pressed="true">
                    <x-admin.icon name="list" :size="20"/>
                </button>
                <button type="button" class="admin-content-view-toggle__btn" data-routes-view="map" aria-label="Карта" aria-pressed="false">
                    <x-admin.icon name="map" :size="20"/>
                </button>
            </div>
        </x-admin.tabs>

        <form class="admin-filters" method="GET" action="{{ route('admin.routes') }}" role="search" aria-label="Фильтры маршрутов">
            @if ($status !== '')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            @if ($moderationFilter !== '')
                <input type="hidden" name="moderation" value="{{ $moderationFilter }}">
            @endif
            <input type="hidden" name="sort" value="{{ $sort }}">
            <label class="admin-search">
                <x-admin.icon name="search" :size="20"/>
                <input type="search" name="q" value="{{ $q }}" placeholder="Поиск по названию или городу" aria-label="Поиск по названию или городу">
            </label>
            <label class="admin-select">
                <select name="region" aria-label="Регион" onchange="this.form.submit()">
                    <option value="">Все регионы</option>
                    @foreach ($regionOptions as $regionOption)
                        <option value="{{ $regionOption }}" @selected($region === $regionOption)>{{ $regionOption }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <label class="admin-select">
                <select name="distance" aria-label="Расстояние" onchange="this.form.submit()">
                    <option value="">Расстояние</option>
                    @foreach ($distanceOptions as $value => $label)
                        <option value="{{ $value }}" @selected($distance === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <label class="admin-select">
                <select name="road_type" aria-label="Тип дороги" onchange="this.form.submit()">
                    <option value="">Тип дороги</option>
                    @foreach ($roadTypeOptions as $value => $label)
                        <option value="{{ $value }}" @selected($roadType === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <button type="submit" class="admin-btn admin-btn--secondary">
                <x-admin.icon name="sliders" :size="20"/>Фильтры
            </button>
            @if ($hasFilters)
                <a class="admin-btn admin-btn--secondary" href="{{ $resetUrl }}">Сбросить</a>
            @endif
        </form>

        <form id="admin-routes-bulk-form" class="admin-bulk" method="POST" action="{{ route('admin.routes.bulk') }}" data-admin-bulk hidden>
            @csrf
            <select name="action" class="admin-input">
                <option value="publish">Опубликовать</option>
                <option value="unpublish">Снять с публикации</option>
                <option value="archive">В архив</option>
                <option value="restore">Восстановить</option>
                <option value="submit">Отправить на проверку</option>
            </select>
            <button type="submit" class="admin-btn admin-btn--secondary admin-btn--sm">Применить</button>
        </form>

        <div class="admin-table-wrap" data-routes-list>
            <table class="admin-table admin-table--media admin-content-table admin-routes-table">
                <thead>
                    <tr>
                        <th scope="col" class="admin-content-check">
                            <input type="checkbox" class="admin-check" data-admin-check-all aria-label="Выбрать все маршруты">
                        </th>
                        <th scope="col">Маршрут</th>
                        <th scope="col">Автор</th>
                        <th scope="col">Длина</th>
                        <th scope="col">В пути</th>
                        <th scope="col">
                            <a class="admin-table__sort" href="{{ $sortUrls['updated'] }}">Обновлён <x-admin.icon name="arrow-down" :size="16"/></a>
                        </th>
                        <th scope="col">Статус</th>
                        <th scope="col" class="admin-table__actions"><span class="admin-visually-hidden">Действия</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($routes as $route)
                        <tr>
                            <td class="admin-content-check">
                                <input type="checkbox" class="admin-check" data-admin-row-check form="admin-routes-bulk-form" name="ids[]" value="{{ $route['id'] }}"
                                       aria-label="Выбрать маршрут {{ $route['name'] }}">
                            </td>
                            <td>
                                <div class="admin-cell-main">
                                    <img class="admin-thumb admin-content-thumb" src="{{ $route['image'] }}" alt=""
                                         width="134" height="55" loading="lazy">
                                    <div class="admin-cell-text">
                                        <span class="admin-cell-title">{{ $route['name'] }}</span>
                                        <span class="admin-cell-meta">{{ $route['cities'] }}</span>
                                        @if ($route['region'] !== '—' || $route['road_type'] !== '—')
                                            <span class="admin-cell-meta">{{ $route['region'] }} · {{ $route['road_type'] }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="admin-content-owner">
                                    <x-admin.avatar :src="$route['avatar']" :name="$route['author']"/>
                                    <span>{{ $route['author'] }}</span>
                                </div>
                            </td>
                            <td class="admin-table__num">{{ $route['length'] }}</td>
                            <td class="admin-table__num">{{ $route['duration'] }}</td>
                            <td class="admin-table__num">{{ $route['updated'] }}</td>
                            <td>
                                <div class="admin-meta-2">
                                    <x-admin.badge :tone="$route['tone']">{{ $route['status'] }}</x-admin.badge>
                                    @if (($route['moderation_status'] ?? 'approved') !== 'approved')
                                        <x-admin.badge :tone="$route['moderation_tone']">{{ $route['moderation_label'] }}</x-admin.badge>
                                    @endif
                                </div>
                            </td>
                            <td class="admin-table__actions">
                                <div class="admin-table__actions-inner">
                                    <a class="admin-icon-btn" href="{{ route('admin.routes.edit', ['id' => $route['id']]) }}"
                                       aria-label="Редактировать маршрут {{ $route['name'] }}">
                                        <x-admin.icon name="pencil" :size="20"/>
                                    </a>
                                    <details class="admin-menu">
                                        <summary aria-label="Действия с маршрутом {{ $route['name'] }}">
                                            <x-admin.icon name="more-horizontal" :size="20"/>
                                        </summary>
                                        <div class="admin-menu__panel">
                                            <a class="admin-menu__item" href="{{ route('admin.routes.edit', ['id' => $route['id']]) }}">
                                                <x-admin.icon name="eye" :size="18"/>Просмотр и характеристики
                                            </a>
                                            <a class="admin-menu__item" href="{{ route('admin.posts.edit', ['id' => $route['id']]) }}">
                                                <x-admin.icon name="pencil" :size="18"/>Редактировать текст
                                            </a>
                                            <form method="POST" action="{{ route('admin.posts.moderation', ['id' => $route['id']]) }}">
                                                @csrf
                                                <input type="hidden" name="action" value="submit">
                                                <button type="submit" class="admin-menu__item">Отправить на проверку</button>
                                            </form>
                                            @if ($route['status'] === 'В архиве')
                                                <form method="POST" action="{{ route('admin.posts.restore', ['id' => $route['id']]) }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit" class="admin-menu__item">
                                                        <x-admin.icon name="refresh-cw" :size="18"/>Восстановить
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('admin.posts.archive', ['id' => $route['id']]) }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit" class="admin-menu__item">
                                                        <x-admin.icon name="archive" :size="18"/>В архив
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="admin-empty-cell">Маршрутов пока нет</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination
            :from="$routes->firstItem() ?? 0"
            :to="$routes->lastItem() ?? 0"
            :total="$routes->total()"
            :current="$routes->currentPage()"
            :last="$routes->lastPage()"
            :url-pattern="$pageUrlPattern"
            :urls="[1 => $firstPageUrl]"
        />

        <div id="admin-routes-map" class="admin-routes-map" data-routes-map hidden style="height: 480px;"></div>
        <script>
            window.__adminRoutesMapData = {!! json_encode($routes->getCollection()->map(fn ($r) => [
                'id' => $r['id'],
                'name' => $r['name'],
                'cities' => $r['cities'],
                'coordinates' => $r['coordinates'],
                'editUrl' => route('admin.routes.edit', ['id' => $r['id']]),
            ])->values()) !!};
        </script>
    </section>
@endsection

@push('admin-scripts')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var list = document.querySelector('[data-routes-list]');
            var mapEl = document.getElementById('admin-routes-map');
            var buttons = document.querySelectorAll('[data-routes-view]');
            var map = null;

            function parseCoords(value) {
                if (!value) return [];
                return String(value).split(';').map(function (part) {
                    var p = part.split(',').map(function (n) { return parseFloat(n.trim()); });
                    return (p.length === 2 && !isNaN(p[0]) && !isNaN(p[1])) ? p : null;
                }).filter(Boolean);
            }

            function showMap() {
                if (!map) {
                    map = L.map(mapEl).setView([55.75, 37.62], 5);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors'
                    }).addTo(map);
                    (window.__adminRoutesMapData || []).forEach(function (route) {
                        var points = parseCoords(route.coordinates);
                        if (!points.length) return;
                        if (points.length > 1) {
                            L.polyline(points, {color: '#2563eb', weight: 4}).addTo(map);
                        }
                        points.forEach(function (point, index) {
                            var marker = L.marker(point).addTo(map)
                                .bindPopup('<a href="' + route.editUrl + '">' + route.name + '</a><br>' + (route.cities || ''));
                            marker.on('click', function () {});
                        });
                    });
                    var allPoints = (window.__adminRoutesMapData || []).flatMap(function (r) { return parseCoords(r.coordinates); });
                    if (allPoints.length) {
                        map.fitBounds(allPoints, {padding: [30, 30]});
                    }
                }
                setTimeout(function () { map.invalidateSize(); }, 50);
            }

            buttons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var view = btn.getAttribute('data-routes-view');
                    buttons.forEach(function (b) {
                        var active = b === btn;
                        b.classList.toggle('is-active', active);
                        b.setAttribute('aria-pressed', active ? 'true' : 'false');
                    });
                    var isMap = view === 'map';
                    list.hidden = isMap;
                    mapEl.hidden = !isMap;
                    if (isMap) showMap();
                });
            });
        });
    </script>
@endpush
