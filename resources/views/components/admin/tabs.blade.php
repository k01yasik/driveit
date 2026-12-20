@props(['tabs' => [], 'label' => 'Разделы'])

<nav class="admin-tabs" aria-label="{{ $label }}">
    @foreach ($tabs as $tab)
        @php
            $isActive = !empty($tab['active']);
            $isDisabled = !empty($tab['disabled']) || empty($tab['href']);
            $countTone = !empty($tab['alert']) ? ' admin-tabs__count--alert' : '';
        @endphp
        @if (!$isDisabled)
            <a href="{{ $tab['href'] }}"
               @class(['admin-tabs__item', 'is-active' => $isActive])
               @if ($isActive) aria-current="page" @endif>
                {{ $tab['label'] }}
                @if (isset($tab['count']))
                    <span class="admin-tabs__count{{ $countTone }}">{{ is_numeric($tab['count']) ? number_format((int) $tab['count'], 0, ',', ' ') : $tab['count'] }}</span>
                @endif
            </a>
        @else
            <span @class(['admin-tabs__item', 'is-disabled' => true]) aria-disabled="true">
                {{ $tab['label'] }}
                @if (isset($tab['count']))
                    <span class="admin-tabs__count{{ $countTone }}">{{ is_numeric($tab['count']) ? number_format((int) $tab['count'], 0, ',', ' ') : $tab['count'] }}</span>
                @endif
            </span>
        @endif
    @endforeach
    @if (isset($slot) && trim($slot) !== '')
        <div class="admin-tabs__spacer">{{ $slot }}</div>
    @endif
</nav>