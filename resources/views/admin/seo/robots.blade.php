@extends('layouts.admin')

@section('admin-title', 'SEO · robots.txt')

@section('content')
    <section class="admin-card admin-seo-card">
        @include('admin.seo._tabs')

        <div class="admin-grid admin-grid--split">
            <section class="admin-settings-group">
                <div class="admin-settings-group__head">
                    <h2 class="admin-settings-group__title">Содержимое robots.txt</h2>
                </div>
                <form method="POST" action="{{ route('admin.seo.robots.update') }}">
                    @csrf
                    <div class="admin-field">
                        <label class="admin-field__label" for="robots-content">Правила (User-agent, Disallow, Allow, Sitemap)</label>
                        <textarea class="admin-textarea" id="robots-content" name="content" rows="12" maxlength="5000" required>{{ old('content', $content) }}</textarea>
                    </div>
                    <div class="admin-settings-actions">
                        <button type="submit" class="admin-btn admin-btn--primary">
                            <x-admin.icon name="check" :size="18"/>Сохранить robots.txt
                        </button>
                        <a class="admin-btn admin-btn--secondary" href="{{ url('robots.txt') }}" target="_blank" rel="noopener">Открыть robots.txt</a>
                    </div>
                </form>
            </section>

            <section class="admin-settings-group">
                <div class="admin-settings-group__head">
                    <h2 class="admin-settings-group__title">История изменений</h2>
                </div>
                @if ($history->isEmpty())
                    <p class="admin-muted">Изменений пока не было.</p>
                @else
                    <ul class="admin-history">
                        @foreach ($history as $entry)
                            <li class="admin-history__item">
                                <div>
                                    <strong>#{{ $entry->id }}</strong>
                                    <span class="admin-cell-meta">{{ $entry->created_at?->format('d.m.Y H:i') }}</span>
                                </div>
                                <form method="POST" action="{{ route('admin.seo.robots.restore', ['id' => $entry->id]) }}">
                                    @csrf
                                    <button type="submit" class="admin-btn admin-btn--secondary admin-btn--sm">Восстановить</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </section>
@endsection
