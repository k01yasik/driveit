@extends('layouts.admin')

@section('admin-title', 'Жалобы')

@section('admin-actions')
    @if (! empty($firstNew))
        <a class="admin-btn admin-btn--primary" href="{{ route('admin.reports.show', ['report' => $firstNew]) }}">
            <x-admin.icon name="clipboard-check" :size="20"/>Начать проверку
        </a>
    @endif
@endsection

@section('content')
    <section class="admin-card admin-moderation-card">
        <x-admin.tabs :tabs="$tabs" label="Разделы жалоб"/>

        <form class="admin-filters" method="GET" action="{{ route('admin.reports') }}" role="search" aria-label="Фильтры жалоб">
            @if ($status !== '')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <input type="hidden" name="sort" value="{{ $sort }}">
            <label class="admin-search">
                <x-admin.icon name="search" :size="20"/>
                <input type="search" name="q" value="{{ $q }}" placeholder="Поиск по тексту жалобы" aria-label="Поиск по тексту жалобы">
            </label>
            <div class="admin-select">
                <select name="reason" aria-label="Причина" onchange="this.form.submit()">
                    <option value="">Все причины</option>
                    @foreach ($reasonOptions as $value => $label)
                        <option value="{{ $value }}" @selected($reason === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </div>
            <div class="admin-select">
                <select name="type" aria-label="Тип объекта" onchange="this.form.submit()">
                    <option value="">Все типы</option>
                    @foreach ($typeOptions as $value => $label)
                        <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </div>
            <div class="admin-select admin-select--lead">
                <span class="admin-select__lead"><x-admin.icon name="calendar" :size="18"/></span>
                <select name="period" aria-label="Период" onchange="this.form.submit()">
                    <option value="">За всё время</option>
                    @foreach ($periodOptions as $value => $label)
                        <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </div>
            <button type="submit" class="admin-btn admin-btn--secondary">
                <x-admin.icon name="sliders" :size="20"/>Фильтры
            </button>
            @if ($hasFilters)
                <a class="admin-btn admin-btn--secondary" href="{{ $resetUrl }}">Сбросить</a>
            @endif
        </form>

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
                            <a class="admin-table__sort" href="{{ $sortUrls['date'] }}">Дата <x-admin.icon name="arrow-down" :size="16"/></a>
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
                                         src="{{ $report['image'] }}"
                                         alt=""
                                         width="104"
                                         height="65"
                                         loading="lazy">
                                    <div class="admin-cell-text">
                                        @if ($report['object_url'])
                                            <a class="admin-cell-title admin-cell-link" href="{{ $report['object_url'] }}">{{ $report['object'] }}</a>
                                        @else
                                            <span class="admin-cell-title">{{ $report['object'] }}</span>
                                        @endif
                                        <span class="admin-cell-meta">{{ $report['type'] }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="admin-sender">
                                    <x-admin.avatar :src="$report['avatar']" :name="$report['sender']" size="lg"/>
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
                                    <a class="admin-icon-btn" href="{{ $report['url'] }}" aria-label="Просмотреть обращение">
                                        <x-admin.icon name="eye" :size="20"/>
                                    </a>
                                    <details class="admin-menu">
                                        <summary aria-label="Действия с жалобой"><x-admin.icon name="more-horizontal" :size="20"/></summary>
                                        <div class="admin-menu__panel">
                                            <a class="admin-menu__item" href="{{ $report['url'] }}">Открыть обращение</a>
                                            @if ($report['object_url'])
                                                <a class="admin-menu__item" href="{{ $report['object_url'] }}">Перейти к объекту</a>
                                            @endif
                                            @if ($report['status_key'] === \App\Report::STATUS_NEW)
                                                <form method="POST" action="{{ route('admin.reports.take', ['report' => $report['id']]) }}">
                                                    @csrf
                                                    <button type="submit" class="admin-menu__item">Взять на проверку</button>
                                                </form>
                                            @endif
                                            @if (in_array($report['status_key'], [\App\Report::STATUS_NEW, \App\Report::STATUS_REVIEWING], true))
                                                <a class="admin-menu__item" href="{{ $report['url'] }}#decision">Подтвердить жалобу</a>
                                                <a class="admin-menu__item admin-menu__item--danger" href="{{ $report['url'] }}#decision">Отклонить жалобу</a>
                                            @endif
                                        </div>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="admin-empty-cell">
                                Жалоб пока нет. Когда участники пожалуются на публикацию, комментарий или профиль, обращения появятся здесь.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination
            :from="$paginator->firstItem() ?? 0"
            :to="$paginator->lastItem() ?? 0"
            :total="$paginator->total()"
            :current="$paginator->currentPage()"
            :last="$paginator->lastPage()"
            :url-pattern="$pageUrlPattern"
            :urls="[1 => $firstPageUrl]"
        />
    </section>
@endsection
