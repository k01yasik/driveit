@extends('layouts.admin')

@section('admin-title', 'Бортжурналы')

@section('admin-actions')
    <button type="button" class="admin-btn admin-btn--primary">
        <x-admin.icon name="plus" :size="20"/>Создать бортжурнал
    </button>
@endsection

@section('content')
    <section class="admin-card admin-content-card">
        <x-admin.tabs :tabs="$tabs" label="Статусы бортжурналов"/>

        <div class="admin-filters" role="search" aria-label="Фильтры бортжурналов">
            <label class="admin-search">
                <x-admin.icon name="search" :size="20"/>
                <input type="search" placeholder="Поиск по авто или владельцу" aria-label="Поиск по авто или владельцу">
            </label>
            <label class="admin-select">
                <select aria-label="Марка">
                    <option>Все марки</option>
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <label class="admin-select">
                <select aria-label="Модель">
                    <option>Все модели</option>
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <label class="admin-select">
                <select aria-label="Год выпуска">
                    <option>Год выпуска</option>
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
            <table class="admin-table admin-table--media admin-content-table admin-journals-table">
                <thead>
                    <tr>
                        <th scope="col" class="admin-content-check">
                            <input type="checkbox" class="admin-check" data-admin-check-all aria-label="Выбрать все бортжурналы">
                        </th>
                        <th scope="col">Автомобиль</th>
                        <th scope="col">Владелец</th>
                        <th scope="col">Пробег</th>
                        <th scope="col">Записей</th>
                        <th scope="col">
                            <span class="admin-table__sort">Последняя запись <x-admin.icon name="arrow-down" :size="16"/></span>
                        </th>
                        <th scope="col">Статус</th>
                        <th scope="col" class="admin-table__actions"><span class="admin-visually-hidden">Действия</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($journals as $journal)
                        <tr>
                            <td class="admin-content-check">
                                <input type="checkbox" class="admin-check" data-admin-row-check
                                       aria-label="Выбрать бортжурнал {{ $journal['name'] }}">
                            </td>
                            <td>
                                <div class="admin-cell-main">
                                    <img class="admin-thumb admin-content-thumb" src="{{ $journal['image'] }}" alt=""
                                         width="134" height="55" loading="lazy">
                                    <div class="admin-cell-text">
                                        <span class="admin-cell-title">{{ $journal['name'] }}</span>
                                        <span class="admin-cell-meta">{{ $journal['meta'] }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="admin-content-owner">
                                    <x-admin.avatar :src="$journal['avatar']" :name="$journal['owner']"/>
                                    <span>{{ $journal['owner'] }}</span>
                                </div>
                            </td>
                            <td class="admin-table__num">{{ $journal['mileage'] }}</td>
                            <td class="admin-table__num">{{ $journal['entries'] }}</td>
                            <td>
                                <div class="admin-meta-2">
                                    <span class="admin-cell-title">{{ $journal['last_title'] }}</span>
                                    <span class="admin-cell-meta admin-table__num">{{ $journal['last_date'] }}</span>
                                </div>
                            </td>
                            <td>
                                <x-admin.badge :tone="$journal['tone']">{{ $journal['status'] }}</x-admin.badge>
                            </td>
                            <td class="admin-table__actions">
                                <div class="admin-table__actions-inner">
                                    <button type="button" class="admin-icon-btn"
                                            aria-label="Редактировать бортжурнал {{ $journal['name'] }}">
                                        <x-admin.icon name="pencil" :size="20"/>
                                    </button>
                                    <details class="admin-menu">
                                        <summary aria-label="Действия с бортжурналом {{ $journal['name'] }}">
                                            <x-admin.icon name="more-horizontal" :size="20"/>
                                        </summary>
                                        <div class="admin-menu__panel">
                                            <a class="admin-menu__item" href="#journal-{{ $loop->iteration }}">
                                                <x-admin.icon name="eye" :size="18"/>Просмотр
                                            </a>
                                            <a class="admin-menu__item" href="#journal-{{ $loop->iteration }}">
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
                            <td colspan="8" class="admin-empty-cell">Бортжурналов пока нет</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination
            :from="$journals->firstItem() ?? 0"
            :to="$journals->lastItem() ?? 0"
            :total="$journals->total()"
            :current="$journals->currentPage()"
            :last="$journals->lastPage()"
            :url-pattern="route('admin.journals') . '?page={page}'"
            :urls="[1 => route('admin.journals')]"
        />
    </section>
@endsection
