@extends('layouts.admin')

@section('admin-title', 'SEO · robots.txt')

@section('admin-actions')
    <a class="admin-btn admin-btn--secondary" href="{{ url('robots.txt') }}" target="_blank" rel="noopener">
        <x-admin.icon name="external" :size="20"/>
        Открыть robots.txt
    </a>
    <button type="submit" form="seo-robots-form" class="admin-btn admin-btn--primary">
        <x-admin.icon name="check" :size="20"/>
        Сохранить robots.txt
    </button>
@endsection

@section('content')
    <section class="admin-card admin-seo-card">
        @include('admin.seo._tabs')

        @if ($errors->any())
            <div class="admin-seo-alert">
                <div class="admin-flash admin-flash--error" role="alert">
                    <strong>robots.txt не сохранён:</strong>
                    <ul class="admin-seo-alert__list">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="admin-settings-grid">
            <div class="admin-settings-col">
                <section class="admin-settings-group">
                    <div class="admin-settings-group__head">
                        <h2 class="admin-settings-group__title">Содержимое robots.txt</h2>
                    </div>

                    <form id="seo-robots-form" method="POST" action="{{ route('admin.seo.robots.update') }}">
                        @csrf
                        <div class="admin-field">
                            <label class="admin-field__label" for="robots-content">Правила (User-agent, Disallow, Allow, Sitemap)</label>
                            <textarea class="admin-textarea admin-seo-code" id="robots-content" name="content" rows="12" maxlength="5000" required
                                      @if ($errors->has('content')) aria-invalid="true" @endif>{{ old('content', $content) }}</textarea>
                            @error('content')
                                <p class="admin-field__error">{{ $message }}</p>
                            @enderror
                        </div>
                    </form>
                </section>
            </div>

            <div class="admin-settings-col">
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
        </div>
    </section>
@endsection
