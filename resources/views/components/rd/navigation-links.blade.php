@props(['active' => '', 'mobile' => false])
@php
    $links = [
        ['name' => 'home', 'label' => 'Главная', 'icon' => 'home', 'url' => route('page.home')],
        ['name' => 'journal', 'label' => 'Бортжурналы', 'icon' => 'car', 'url' => route('category.show', ['category' => 'journal'])],
        ['name' => 'routes', 'label' => 'Маршруты', 'icon' => 'pin', 'url' => route('category.show', ['category' => 'routes'])],
        ['name' => 'posts', 'label' => 'Посты', 'icon' => 'posts', 'url' => route('posts.index')],
        ['name' => 'calculators', 'label' => 'Калькуляторы', 'icon' => 'calculator', 'url' => route('calculators.index')],
    ];
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('navigation_items')) {
            $items = \App\NavigationItem::query()->where('is_visible', true)->orderBy('sort_order')->orderBy('id')->get();
            if ($items->isNotEmpty()) {
                $nameFor = static function (string $url): string {
                    $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
                    if ($path === '') {
                        return 'home';
                    }
                    if (str_starts_with($path, 'category/')) {
                        return substr($path, strlen('category/'));
                    }

                    return $path === 'posts' ? 'posts' : $path;
                };
                $links = $items->map(fn ($item): array => [
                    'name' => $nameFor((string) $item->url),
                    'label' => (string) $item->label,
                    'icon' => (string) $item->icon,
                    'url' => str_starts_with((string) $item->url, 'http') ? (string) $item->url : url($item->url),
                ])->all();
            }
        }
    } catch (\Throwable) {
        // До миграции используем встроенное меню.
    }
@endphp
@foreach ($links as $link)
    <a class="rd-nav__item {{ $active === $link['name'] ? 'is-active' : '' }}" href="{{ $link['url'] }}" @if ($active === $link['name']) aria-current="page" @endif>
        <x-rd.navigation-icon :name="($mobile ? 'mobile-' : '') . $link['icon']" />{{ $link['label'] }}
    </a>
@endforeach
