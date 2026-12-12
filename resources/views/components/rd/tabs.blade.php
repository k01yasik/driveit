@props(['sections' => collect(), 'active' => 'home'])
<div class="rd-tabs">
    <a class="rd-tab {{ $active === 'home' ? 'is-active' : '' }}" href="{{ route('page.home') }}">
        <x-rd.icon name="home" />Все записи
    </a>
    @foreach ($sections as $section)
        <a class="rd-tab {{ $active === $section->name ? 'is-active' : '' }}"
           href="{{ route('category.show', ['category' => $section->name]) }}">
            <x-rd.section-icon :slug="$section->name" />{{ $section->displayName }}
        </a>
    @endforeach
</div>
