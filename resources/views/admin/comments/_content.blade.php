<section class="admin-card admin-moderation-card">
    <x-admin.tabs :tabs="$tabs" label="Разделы комментариев"/>

    <form class="admin-filters" method="GET" action="{{ route($filterAction) }}" role="search" aria-label="Фильтры комментариев">
        <input type="hidden" name="sort" value="{{ $sort }}">
        <label class="admin-search">
            <x-admin.icon name="search" :size="20"/>
            <input type="search" name="q" value="{{ $q }}" placeholder="Поиск по тексту или автору" aria-label="Поиск по тексту или автору">
        </label>
        <label class="admin-select">
            <select name="post" aria-label="Публикация" onchange="this.form.submit()">
                <option value="">Все публикации</option>
                @foreach ($postOptions as $optionPostId => $optionPostTitle)
                    <option value="{{ $optionPostId }}" @selected($postId === (int) $optionPostId)>{{ $optionPostTitle }}</option>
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

    <form id="admin-comments-bulk-form" class="admin-bulk" method="POST" action="{{ route('admin.comments.bulk') }}" data-admin-bulk hidden>
        @csrf
        <span>Выбрано: <span data-admin-count>0</span></span>
        <select name="action" aria-label="Массовое действие" required>
            <option value="publish">Одобрить</option>
            <option value="unpublish">Скрыть</option>
            <option value="spam">Пометить спамом</option>
            <option value="pending">Вернуть на проверку</option>
        </select>
        <button type="submit" class="admin-btn admin-btn--secondary admin-btn--sm">Применить</button>
    </form>

    @include('admin.comments._table', [
        'comments' => $comments,
        'postTypes' => $postTypes,
        'unpublished' => $unpublished,
    ])

    @if ($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
        <x-admin.pagination
            :from="$paginator->firstItem() ?? 0"
            :to="$paginator->lastItem() ?? 0"
            :total="$paginator->total()"
            :current="$paginator->currentPage()"
            :last="$paginator->lastPage()"
            :url-pattern="str_replace('__PAGE__', '{page}', $paginatePattern ?? route('admin.comments.paginate', ['id' => '__PAGE__']))"
            :urls="[1 => $firstPageUrl ?? route('admin.comments')]"
        />
    @endif
</section>
