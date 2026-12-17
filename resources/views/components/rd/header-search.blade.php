@props(['query', 'mobile' => false])
@php
    $id = $mobile ? 'rd-mobile-search' : 'rd-search';
    $examples = [
        ['title' => 'Как подготовить автомобиль к зиме', 'type' => 'Статья', 'icon' => 'posts', 'photo' => 'tyre'],
        ['title' => 'Зима за рулём BMW E46', 'type' => 'Бортжурнал', 'icon' => 'car', 'photo' => 'bmw'],
        ['title' => 'Зимний маршрут по Карелии', 'type' => 'Маршрут', 'icon' => 'pin', 'photo' => 'road'],
    ];
@endphp
<form class="{{ $mobile ? 'rd-header__panel rd-search-panel' : 'rd-search' }}" role="search" method="GET" action="{{ route('search.index') }}" data-rd-search>
    @if ($mobile)
        <div class="rd-header__panel-heading">
            <h2>Поиск</h2>
            <button type="button" class="rd-header__close rd-header__cross" aria-label="Закрыть поиск" data-rd-close></button>
        </div>
    @endif
    <div class="rd-search__field">
        <label class="rd-sr" for="{{ $id }}-input">Поиск по сайту</label>
        <button class="rd-search__submit" type="submit" aria-label="Найти">
            @if ($mobile)
                <x-rd.navigation-icon name="panel-search" />
            @else
                <x-rd.navigation-icon name="desktop-search" />
                <x-rd.navigation-icon name="desktop-search-active" />
            @endif
        </button>
        <input id="{{ $id }}-input" name="search" type="search" placeholder="Поиск по сайту…" value="{{ $query }}" required>
        <button class="rd-search__clear" type="button" aria-label="Очистить поиск" data-rd-clear hidden>
            @if ($mobile)
                <span class="rd-header__cross" aria-hidden="true"></span>
            @else
                <x-rd.navigation-icon name="desktop-clear" />
            @endif
        </button>
    </div>
    <div class="{{ $mobile ? 'rd-search__results' : 'rd-header__panel rd-search__results' }}" @unless ($mobile) hidden @endunless data-rd-search-results>
        <ul class="rd-header__list" aria-label="Примеры публикаций" data-rd-search-examples>
            @foreach ($examples as $example)
                <li class="rd-search__result" data-rd-search-example="зима">
                    @if ($mobile)
                        <x-rd.navigation-icon :name="'result-' . $example['icon']" />
                    @else
                        <img class="rd-search__result-photo" src="{{ asset('images/rd/navigation/search-winter-' . $example['photo'] . '.jpg') }}" width="85" height="47" alt="" loading="lazy">
                    @endif
                    <span class="rd-search__result-text">
                        <strong>{{ $example['title'] }}</strong>
                        <span>{{ $example['type'] }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
        {{-- живые подсказки: строки строит header-search.ts из /search/suggest --}}
        <ul class="rd-header__list" aria-label="Результаты поиска" data-rd-search-list hidden></ul>
        <p class="rd-search__noresults" data-rd-search-empty hidden>Ничего не найдено</p>
        <button class="rd-header__panel-footer" type="submit" data-rd-search-footer hidden>Все результаты <x-rd.navigation-icon name="desktop-arrow" /></button>
    </div>
</form>
