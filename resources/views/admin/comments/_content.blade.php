<section class="admin-card admin-moderation-card">
    <x-admin.tabs :tabs="$tabs" label="Разделы комментариев"/>

    <div class="admin-filters" role="search" aria-label="Фильтры комментариев">
        <label class="admin-search">
            <x-admin.icon name="search" :size="20"/>
            <input type="search" placeholder="Поиск по тексту или автору" aria-label="Поиск по тексту или автору">
        </label>
        <label class="admin-select">
            <select aria-label="Публикация">
                <option>Все публикации</option>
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

    @include('admin.comments._table', [
        'comments' => $comments,
        'postTypes' => $postTypes,
        'unpublished' => $unpublished,
    ])

    @if (!$unpublished && $paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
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
