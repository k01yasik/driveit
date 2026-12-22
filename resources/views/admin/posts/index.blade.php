@extends('layouts.admin')

@section('admin-title', 'Публикации')

@section('admin-actions')
    <a class="admin-btn admin-btn--primary" href="{{ route('admin.posts.create') }}">
        <x-admin.icon name="plus" :size="20"/>Создать пост
    </a>
@endsection

@section('content')
    @php
        $formatNumber = static fn ($value): string => (int) $value > 0 ? number_format((int) $value, 0, ',', ' ') : '—';
    @endphp

    <section class="admin-card admin-content-card">
        <x-admin.tabs :tabs="$tabs" label="Статусы публикаций"/>

        <div class="admin-filters" role="search" aria-label="Фильтры публикаций">
            <label class="admin-search">
                <x-admin.icon name="search" :size="20"/>
                <input type="search" placeholder="Поиск по названию" aria-label="Поиск по названию">
            </label>
            <label class="admin-select">
                <select aria-label="Тип публикации">
                    <option>Все типы</option>
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <label class="admin-select">
                <select aria-label="Автор">
                    <option>Все авторы</option>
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

        <div class="admin-bulk" data-admin-bulk hidden>
            Выбрано: <span data-admin-count>0</span>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table admin-table--media admin-content-table admin-posts-table">
                <thead>
                    <tr>
                        <th scope="col" class="admin-content-check">
                            <input type="checkbox" class="admin-check" data-admin-check-all aria-label="Выбрать все публикации">
                        </th>
                        <th scope="col">Публикация</th>
                        <th scope="col">Автор</th>
                        <th scope="col">Статус</th>
                        <th scope="col">
                            <span class="admin-table__sort">Дата <x-admin.icon name="arrow-down" :size="16"/></span>
                        </th>
                        <th scope="col" class="admin-content-count" aria-label="Просмотры">
                            <x-admin.icon name="eye" :size="20"/>
                        </th>
                        <th scope="col" class="admin-content-count" aria-label="Комментарии">
                            <x-admin.icon name="message-square" :size="20"/>
                        </th>
                        <th scope="col" class="admin-table__actions"><span class="admin-visually-hidden">Действия</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($posts as $post)
                        <tr>
                            <td class="admin-content-check">
                                <input type="checkbox" class="admin-check" data-admin-row-check
                                       aria-label="Выбрать публикацию {{ $post['name'] }}">
                            </td>
                            <td>
                                <div class="admin-cell-main">
                                    <img class="admin-thumb" src="{{ asset($post['image_path']) }}" alt=""
                                         width="127" height="53" loading="lazy">
                                    <div class="admin-cell-text">
                                        <a class="admin-cell-title" href="{{ route('admin.posts.show', ['id' => $post['id']]) }}">
                                            {{ $post['name'] }}
                                        </a>
                                        <span class="admin-cell-meta">{{ $post['type_label'] }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $post['author_name'] }}</td>
                            <td>
                                <x-admin.badge :tone="$post['status_tone']">{{ $post['status_label'] }}</x-admin.badge>
                            </td>
                            <td>
                                <div class="admin-meta-2 admin-table__num">
                                    <span>{{ $post['date_label'] }}</span>
                                    <span class="admin-muted">{{ $post['time_label'] }}</span>
                                </div>
                            </td>
                            <td class="admin-table__num admin-content-count">{{ $formatNumber($post['views'] ?? 0) }}</td>
                            <td class="admin-table__num admin-content-count">{{ $formatNumber($post['comments_total'] ?? ($post['comments_count'] ?? 0)) }}</td>
                            <td class="admin-table__actions">
                                <div class="admin-table__actions-inner">
                                    <a class="admin-icon-btn" href="{{ route('admin.posts.edit', ['id' => $post['id']]) }}"
                                       aria-label="Редактировать публикацию {{ $post['name'] }}">
                                        <x-admin.icon name="pencil" :size="20"/>
                                    </a>
                                    <details class="admin-menu">
                                        <summary aria-label="Действия с публикацией {{ $post['name'] }}">
                                            <x-admin.icon name="more-horizontal" :size="20"/>
                                        </summary>
                                        <div class="admin-menu__panel">
                                            <a class="admin-menu__item" href="{{ route('admin.posts.show', ['id' => $post['id']]) }}">
                                                <x-admin.icon name="eye" :size="18"/>Просмотр
                                            </a>
                                            @if ($post['archived_at'] !== null)
                                                <form method="POST" action="{{ route('admin.posts.restore', ['id' => $post['id']]) }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit" class="admin-menu__item">
                                                        <x-admin.icon name="refresh-cw" :size="18"/>Восстановить
                                                    </button>
                                                </form>
                                            @else
                                                @if ($post['is_published'])
                                                    <form method="POST" action="{{ route('admin.posts.unpublish', ['id' => $post['id']]) }}">
                                                        @csrf
                                                        @method('PUT')
                                                        <button type="submit" class="admin-menu__item">
                                                            <x-admin.icon name="eye-off" :size="18"/>Снять с публикации
                                                        </button>
                                                    </form>
                                                @else
                                                    <form method="POST" action="{{ route('admin.posts.publish', ['id' => $post['id']]) }}">
                                                        @csrf
                                                        @method('PUT')
                                                        <button type="submit" class="admin-menu__item">
                                                            <x-admin.icon name="check" :size="18"/>Опубликовать
                                                        </button>
                                                    </form>
                                                @endif
                                                <form method="POST" action="{{ route('admin.posts.archive', ['id' => $post['id']]) }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit" class="admin-menu__item admin-menu__item--danger">
                                                        <x-admin.icon name="archive" :size="18"/>В архив
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-admin.pagination
            :from="$posts->firstItem() ?? 0"
            :to="$posts->lastItem() ?? 0"
            :total="$posts->total()"
            :current="$posts->currentPage()"
            :last="$posts->lastPage()"
            :url-pattern="$pageUrlPattern"
            :urls="[1 => $firstPageUrl ?? route('admin.posts')]"
        />
    </section>
@endsection
