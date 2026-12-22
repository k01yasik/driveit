@extends('layouts.admin')

@section('admin-title', 'Бортжурналы')

@section('admin-actions')
    <a class="admin-btn admin-btn--primary" href="{{ route('admin.journals.create') }}">
        <x-admin.icon name="plus" :size="20"/>Создать бортжурнал
    </a>
@endsection

@section('content')
    <section class="admin-card admin-content-card">
        <x-admin.tabs :tabs="$tabs" label="Статусы бортжурналов"/>

        <form class="admin-filters" method="GET" action="{{ route('admin.journals') }}" role="search" aria-label="Фильтры бортжурналов">
            @if ($status !== '')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <input type="hidden" name="sort" value="{{ $sort }}">
            <label class="admin-search">
                <x-admin.icon name="search" :size="20"/>
                <input type="search" name="q" value="{{ $q }}" placeholder="Поиск по авто или владельцу" aria-label="Поиск по авто или владельцу">
            </label>
            <label class="admin-select">
                <select name="make" aria-label="Марка" onchange="this.form.submit()">
                    <option value="">Все марки</option>
                    @foreach ($makeOptions as $makeOption)
                        <option value="{{ $makeOption }}" @selected($make === $makeOption)>{{ $makeOption }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <label class="admin-select">
                <select name="model" aria-label="Модель" onchange="this.form.submit()">
                    <option value="">Все модели</option>
                    @foreach ($modelOptions as $modelOption)
                        <option value="{{ $modelOption }}" @selected($model === $modelOption)>{{ $modelOption }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <label class="admin-select">
                <select name="year" aria-label="Год выпуска" onchange="this.form.submit()">
                    <option value="">Год выпуска</option>
                    @foreach ($yearOptions as $yearOption)
                        <option value="{{ $yearOption }}" @selected((int) $year === (int) $yearOption)>{{ $yearOption }}</option>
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

        <form id="journals-bulk" class="admin-bulk" method="POST" action="{{ route('admin.journals.bulk') }}" data-admin-bulk hidden>
            @csrf
            <span>Выбрано: <span data-admin-count>0</span></span>
            <select name="action" aria-label="Массовое действие" required>
                <option value="active">Активировать</option>
                <option value="pending">На проверку</option>
                <option value="hidden">Скрыть</option>
                <option value="archived">В архив</option>
            </select>
            <button type="submit" class="admin-btn admin-btn--secondary admin-btn--sm">Применить</button>
        </form>

        <div class="admin-table-wrap">
            <table class="admin-table admin-table--media admin-content-table admin-journals-table">
                <thead>
                    <tr>
                        <th scope="col" class="admin-content-check">
                            <input type="checkbox" class="admin-check" data-admin-check-all aria-label="Выбрать все бортжурналы">
                        </th>
                        <th scope="col">Автомобиль</th>
                        <th scope="col">Владелец</th>
                        <th scope="col">
                            <a class="admin-table__sort" href="{{ $sortUrls['mileage'] }}">Пробег <x-admin.icon name="arrow-down" :size="16"/></a>
                        </th>
                        <th scope="col">
                            <a class="admin-table__sort" href="{{ $sortUrls['entries'] }}">Записей <x-admin.icon name="arrow-down" :size="16"/></a>
                        </th>
                        <th scope="col">
                            <a class="admin-table__sort" href="{{ $sortUrls['last'] }}">Последняя запись <x-admin.icon name="arrow-down" :size="16"/></a>
                        </th>
                        <th scope="col">Статус</th>
                        <th scope="col" class="admin-table__actions"><span class="admin-visually-hidden">Действия</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($journals as $journal)
                        <tr>
                            <td class="admin-content-check">
                                <input type="checkbox" class="admin-check" name="ids[]" value="{{ $journal['id'] }}" data-admin-row-check
                                       form="journals-bulk"
                                       aria-label="Выбрать бортжурнал {{ $journal['name'] }}">
                            </td>
                            <td>
                                <div class="admin-cell-main">
                                    <img class="admin-thumb admin-content-thumb" src="{{ $journal['image'] }}" alt=""
                                         width="134" height="55" loading="lazy">
                                    <div class="admin-cell-text">
                                        <a class="admin-cell-title" href="{{ route('admin.journals.show', ['car' => $journal['id']]) }}">{{ $journal['name'] }}</a>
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
                                    <a class="admin-icon-btn" href="{{ route('admin.journals.edit', ['car' => $journal['id']]) }}"
                                       aria-label="Редактировать бортжурнал {{ $journal['name'] }}">
                                        <x-admin.icon name="pencil" :size="20"/>
                                    </a>
                                    <details class="admin-menu">
                                        <summary aria-label="Действия с бортжурналом {{ $journal['name'] }}">
                                            <x-admin.icon name="more-horizontal" :size="20"/>
                                        </summary>
                                        <div class="admin-menu__panel">
                                            <a class="admin-menu__item" href="{{ route('admin.journals.show', ['car' => $journal['id']]) }}">
                                                <x-admin.icon name="eye" :size="18"/>Просмотр
                                            </a>
                                            <a class="admin-menu__item" href="{{ route('admin.journals.edit', ['car' => $journal['id']]) }}">
                                                <x-admin.icon name="pencil" :size="18"/>Редактировать
                                            </a>
                                            @foreach (['hidden' => ['Скрыть', 'eye-off'], 'archived' => ['В архив', 'archive'], 'active' => ['Активировать', 'check']] as $actionStatus => [$label, $icon])
                                                @if ($journal['status_key'] !== $actionStatus)
                                                    <form method="POST" action="{{ route('admin.journals.status', ['car' => $journal['id']]) }}">
                                                        @csrf
                                                        <input type="hidden" name="status" value="{{ $actionStatus }}">
                                                        <button type="submit" class="admin-menu__item"><x-admin.icon :name="$icon" :size="18"/>{{ $label }}</button>
                                                    </form>
                                                @endif
                                            @endforeach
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
            :url-pattern="$pageUrlPattern"
            :urls="[1 => $firstPageUrl]"
        />
    </section>
@endsection
