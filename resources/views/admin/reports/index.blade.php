@extends('layouts.admin')

@section('admin-title', 'Жалобы')

@section('admin-actions')
    @if ($reports !== [])
        <button type="button" class="admin-btn admin-btn--primary">
            <x-admin.icon name="clipboard-check" :size="20"/>Начать проверку
        </button>
    @endif
@endsection

@section('content')
    <section class="admin-card admin-moderation-card">
        <x-admin.tabs :tabs="$tabs" label="Разделы жалоб"/>

        <div class="admin-filters" role="search" aria-label="Фильтры жалоб">
            <label class="admin-search">
                <x-admin.icon name="search" :size="20"/>
                <input type="search" placeholder="Поиск по тексту жалобы" aria-label="Поиск по тексту жалобы">
            </label>
            <label class="admin-select">
                <select aria-label="Причина">
                    <option>Все причины</option>
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <label class="admin-select">
                <select aria-label="Тип объекта">
                    <option>Все типы</option>
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <label class="admin-select admin-select--lead">
                <span class="admin-select__lead"><x-admin.icon name="calendar" :size="18"/></span>
                <select aria-label="Период">
                    <option>За всё время</option>
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <button type="button" class="admin-btn admin-btn--secondary">
                <x-admin.icon name="sliders" :size="20"/>Фильтры
            </button>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table admin-table--detailed admin-moderation-table admin-reports-table">
                <thead>
                    <tr>
                        <th scope="col" class="admin-table__check">
                            <input type="checkbox" class="admin-check" aria-label="Выбрать все жалобы">
                        </th>
                        <th scope="col">Причина</th>
                        <th scope="col">Объект жалобы</th>
                        <th scope="col">Отправитель</th>
                        <th scope="col">
                            <span class="admin-table__sort">Дата <x-admin.icon name="arrow-down" :size="16"/></span>
                        </th>
                        <th scope="col">Статус</th>
                        <th scope="col" class="admin-table__actions"><span class="admin-visually-hidden">Действия</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reports as $report)
                        <tr>
                            <td class="admin-table__check">
                                <input type="checkbox" class="admin-check" aria-label="Выбрать жалобу №{{ $report['id'] }}">
                            </td>
                            <td>
                                <div class="admin-report-reason">
                                    <span class="admin-report-reason__title">{{ $report['reason'] }}</span>
                                    <span class="admin-cell-meta">{{ $report['details'] }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="admin-report-object">
                                    <img class="admin-thumb admin-thumb--sm"
                                         src="{{ asset($report['image']) }}"
                                         alt=""
                                         width="104"
                                         height="65"
                                         loading="lazy">
                                    <div class="admin-cell-text">
                                        <a class="admin-cell-title admin-cell-link" href="#report-{{ $report['id'] }}">{{ $report['object'] }}</a>
                                        <span class="admin-cell-meta">{{ $report['type'] }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="admin-sender">
                                    <x-admin.avatar :src="asset($report['avatar'])" :name="$report['sender']" size="lg"/>
                                    <span class="admin-sender__name">{{ $report['sender'] }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="admin-meta-2 admin-table__num">
                                    <span>{{ $report['date'] }}</span>
                                    <span class="admin-muted">{{ $report['time'] }}</span>
                                </div>
                            </td>
                            <td>
                                <x-admin.badge :tone="$report['tone']">{{ $report['status'] }}</x-admin.badge>
                            </td>
                            <td class="admin-table__actions">
                                <div class="admin-table__actions-inner">
                                    <button type="button" class="admin-icon-btn" aria-label="Просмотреть обращение">
                                        <x-admin.icon name="eye" :size="20"/>
                                    </button>
                                    <details class="admin-menu">
                                        <summary aria-label="Действия с жалобой"><x-admin.icon name="more-horizontal" :size="20"/></summary>
                                        <div class="admin-menu__panel">
                                            <a class="admin-menu__item" href="#report-{{ $report['id'] }}">Открыть обращение</a>
                                            <button type="button" class="admin-menu__item">Взять на проверку</button>
                                            <button type="button" class="admin-menu__item">Подтвердить жалобу</button>
                                            <button type="button" class="admin-menu__item admin-menu__item--danger">Отклонить жалобу</button>
                                        </div>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="admin-empty-cell">
                                Жалоб пока нет: приём жалоб с сайта и модерация обращений появятся на следующем этапе.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination
            :from="0"
            :to="0"
            :total="0"
            :current="1"
            :last="1"
            :url-pattern="route('admin.reports') . '?page={page}'"
        />
    </section>
@endsection
