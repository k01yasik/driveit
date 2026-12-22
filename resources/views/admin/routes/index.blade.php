@extends('layouts.admin')

@section('admin-title', 'Маршруты')

@section('admin-actions')
    <button type="button" class="admin-btn admin-btn--primary">
        <x-admin.icon name="plus" :size="20"/>Создать маршрут
    </button>
@endsection

@section('content')
    <section class="admin-card admin-content-card">
        <x-admin.tabs :tabs="$tabs" label="Статусы маршрутов">
            <div class="admin-content-view-toggle" role="group" aria-label="Вид списка">
                <button type="button" class="admin-content-view-toggle__btn is-active" aria-label="Список" aria-pressed="true">
                    <x-admin.icon name="list" :size="20"/>
                </button>
                <button type="button" class="admin-content-view-toggle__btn" aria-label="Карта" aria-pressed="false">
                    <x-admin.icon name="map" :size="20"/>
                </button>
            </div>
        </x-admin.tabs>

        <div class="admin-filters" role="search" aria-label="Фильтры маршрутов">
            <label class="admin-search">
                <x-admin.icon name="search" :size="20"/>
                <input type="search" placeholder="Поиск по названию или городу" aria-label="Поиск по названию или городу">
            </label>
            <label class="admin-select">
                <select aria-label="Регион">
                    <option>Все регионы</option>
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <label class="admin-select">
                <select aria-label="Расстояние">
                    <option>Расстояние</option>
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <label class="admin-select">
                <select aria-label="Тип дороги">
                    <option>Тип дороги</option>
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <button type="button" class="admin-btn admin-btn--secondary">
                <x-admin.icon name="sliders" :size="20"/>Фильтры
            </button>
        </div>

        <div class="admin-bulk" data-admin-bulk hidden>
            Выбрано: <span data-admin-count>0</span>
        </div>

        <div class="admin-table-wrap">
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
                            <span class="admin-table__sort">Обновлён <x-admin.icon name="arrow-down" :size="16"/></span>
                        </th>
                        <th scope="col">Статус</th>
                        <th scope="col" class="admin-table__actions"><span class="admin-visually-hidden">Действия</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($routes as $route)
                        <tr>
                            <td class="admin-content-check">
                                <input type="checkbox" class="admin-check" data-admin-row-check
                                       aria-label="Выбрать маршрут {{ $route['name'] }}">
                            </td>
                            <td>
                                <div class="admin-cell-main">
                                    <img class="admin-thumb admin-content-thumb" src="{{ $route['image'] }}" alt=""
                                         width="134" height="55" loading="lazy">
                                    <div class="admin-cell-text">
                                        <span class="admin-cell-title">{{ $route['name'] }}</span>
                                        <span class="admin-cell-meta">{{ $route['cities'] }}</span>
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
                                <x-admin.badge :tone="$route['tone']">{{ $route['status'] }}</x-admin.badge>
                            </td>
                            <td class="admin-table__actions">
                                <div class="admin-table__actions-inner">
                                    <button type="button" class="admin-icon-btn"
                                            aria-label="Редактировать маршрут {{ $route['name'] }}">
                                        <x-admin.icon name="pencil" :size="20"/>
                                    </button>
                                    <details class="admin-menu">
                                        <summary aria-label="Действия с маршрутом {{ $route['name'] }}">
                                            <x-admin.icon name="more-horizontal" :size="20"/>
                                        </summary>
                                        <div class="admin-menu__panel">
                                            <a class="admin-menu__item" href="#route-{{ $loop->iteration }}">
                                                <x-admin.icon name="eye" :size="18"/>Просмотр
                                            </a>
                                            <a class="admin-menu__item" href="#route-{{ $loop->iteration }}">
                                                <x-admin.icon name="pencil" :size="18"/>Редактировать
                                            </a>
                                            <button type="button" class="admin-menu__item">
                                                <x-admin.icon name="archive" :size="18"/>В архив
                                            </button>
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
            :url-pattern="route('admin.routes') . '?page={page}'"
            :urls="[1 => route('admin.routes')]"
        />
    </section>
@endsection
