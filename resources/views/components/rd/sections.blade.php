@props(['sections' => collect(), 'sidebarSections' => []])
{{-- «Разделы»: четыре строки с иконками и стрелками + пейзаж с елями внизу --}}
<section class="rd-panel">
    <div class="rd-links">
        <h2 class="rd-links__title">Разделы</h2>
        <nav aria-label="Разделы сайта">
            @foreach (($sidebarSections ?? []) as $row)
                <a class="rd-links__item" href="{{ route('category.show', ['category' => $row['name']]) }}">
                    <x-rd.section-icon :slug="$row['name']" />
                    {{ $row['label'] }}
                    <x-rd.icon name="chevron-right" />
                </a>
            @endforeach
        </nav>
    </div>
    <img class="rd-links__decor" src="/images/rd/shapes/firs.png" alt="" aria-hidden="true">
</section>
