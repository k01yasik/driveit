@props(['sections' => collect()])
<section class="rd-panel">
    <h2 class="rd-panel__head"><x-rd.icon name="tag" />Разделы</h2>
    <nav class="rd-links">
        @foreach ($sections as $section)
            <a class="rd-links__item" href="{{ route('category.show', ['category' => $section->name]) }}">
                <x-rd.section-icon :slug="$section->name" />
                {{ $section->displayName }}
                <x-rd.icon name="chevron-right" class="rd-icon--end" />
            </a>
        @endforeach
        <svg class="rd-links__decor" viewBox="0 0 280 34" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 34V16l38-12 30 14 42-12 36 16 40-14 34 12 30-8 30 12v10z" fill="currentColor" />
        </svg>
    </nav>
</section>
