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

        <form class="admin-filters" method="GET" action="{{ route('admin.posts') }}" role="search" aria-label="Фильтры публикаций">
            @if ($status !== '')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            @if ($moderationFilter !== '')
                <input type="hidden" name="moderation" value="{{ $moderationFilter }}">
            @endif
            <input type="hidden" name="sort" value="{{ $sort }}">
            <label class="admin-search">
                <x-admin.icon name="search" :size="20"/>
                <input type="search" name="q" value="{{ $q }}" placeholder="Поиск по названию" aria-label="Поиск по названию">
            </label>
            <label class="admin-select">
                <select name="type" aria-label="Тип публикации" onchange="this.form.submit()">
                    <option value="">Все типы</option>
                    @foreach ($typeOptions as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}" @selected($type === $typeKey)>{{ $typeLabel }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <label class="admin-select">
                <select name="author" aria-label="Автор" onchange="this.form.submit()">
                    <option value="">Все авторы</option>
                    @foreach ($authorOptions as $authorOptionId => $authorOptionName)
                        <option value="{{ $authorOptionId }}" @selected((int) $authorId === (int) $authorOptionId)>{{ $authorOptionName }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <label class="admin-select admin-select--lead">
                <span class="admin-select__lead"><x-admin.icon name="calendar" :size="18"/></span>
                <select name="period" aria-label="Период" onchange="this.form.submit()">
                    @foreach ($periodOptions as $periodKey => $periodLabel)
                        <option value="{{ $periodKey }}" @selected($period === $periodKey)>{{ $periodLabel }}</option>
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

        <form id="admin-posts-bulk-form" class="admin-bulk" method="POST" action="{{ route('admin.posts.bulk') }}" data-admin-bulk hidden>
            @csrf
            <span>Выбрано: <span data-admin-count>0</span></span>
            <select name="action" aria-label="Массовое действие" required>
                <option value="publish">Опубликовать</option>
                <option value="unpublish">Снять с публикации</option>
                <option value="archive">В архив</option>
                <option value="restore">Восстановить</option>
            </select>
            <button type="submit" class="admin-btn admin-btn--secondary admin-btn--sm">Применить</button>
        </form>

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
                            <a class="admin-table__sort" href="{{ $sortUrls['date'] }}">Дата <x-admin.icon name="arrow-down" :size="16"/></a>
                        </th>
                        <th scope="col" class="admin-content-count">
                            <a class="admin-table__sort" href="{{ $sortUrls['views'] }}" aria-label="Просмотры" title="Просмотры">
                                <x-admin.icon name="eye" :size="20"/>
                            </a>
                        </th>
                        <th scope="col" class="admin-content-count">
                            <a class="admin-table__sort" href="{{ $sortUrls['comments'] }}" aria-label="Комментарии" title="Комментарии">
                                <x-admin.icon name="message-square" :size="20"/>
                            </a>
                        </th>
                        <th scope="col" class="admin-table__actions"><span class="admin-visually-hidden">Действия</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($posts as $post)
                        <tr>
                            <td class="admin-content-check">
                                <input type="checkbox" class="admin-check" data-admin-row-check
                                       form="admin-posts-bulk-form" name="ids[]" value="{{ $post['id'] }}"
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
                                <div class="admin-meta-2">
                                    <x-admin.badge :tone="$post['status_tone']">{{ $post['status_label'] }}</x-admin.badge>
                                    @if (($post['moderation_status'] ?? 'approved') !== 'approved')
                                        <span title="{{ $post['moderation_reason'] ?? '' }}">
                                            <x-admin.badge :tone="$post['moderation_tone']">{{ $post['moderation_label'] }}</x-admin.badge>
                                        </span>
                                    @endif
                                </div>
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
                                            @if (($post['moderation_status'] ?? 'approved') === 'pending')
                                                <form method="POST" action="{{ route('admin.posts.moderation', ['id' => $post['id']]) }}">
                                                    @csrf
                                                    <input type="hidden" name="action" value="approve">
                                                    <button type="submit" class="admin-menu__item">
                                                        <x-admin.icon name="check" :size="18"/>Одобрить
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.posts.moderation', ['id' => $post['id']]) }}">
                                                    @csrf
                                                    <input type="hidden" name="action" value="revision">
                                                    <input class="admin-input" type="text" name="reason" placeholder="Что доработать" aria-label="Причина возврата на доработку" required>
                                                    <button type="submit" class="admin-menu__item">
                                                        <x-admin.icon name="refresh-cw" :size="18"/>На доработку
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.posts.moderation', ['id' => $post['id']]) }}">
                                                    @csrf
                                                    <input type="hidden" name="action" value="reject">
                                                    <input class="admin-input" type="text" name="reason" placeholder="Причина отклонения" aria-label="Причина отклонения" required>
                                                    <button type="submit" class="admin-menu__item admin-menu__item--danger">
                                                        <x-admin.icon name="x" :size="18"/>Отклонить
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('admin.posts.moderation', ['id' => $post['id']]) }}">
                                                    @csrf
                                                    <input type="hidden" name="action" value="submit">
                                                    <button type="submit" class="admin-menu__item">
                                                        <x-admin.icon name="flag" :size="18"/>Отправить на проверку
                                                    </button>
                                                </form>
                                            @endif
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
