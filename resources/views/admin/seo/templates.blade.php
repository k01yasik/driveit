@extends('layouts.admin')

@section('admin-title', 'SEO · Шаблоны')

@section('content')
    <section class="admin-card admin-seo-card">
        @include('admin.seo._tabs')

        <form method="POST" action="{{ route('admin.seo.templates.update') }}">
            @csrf
            <div class="admin-settings-grid">
                @foreach ($templates as $type => $template)
                    <section class="admin-settings-group">
                        <div class="admin-settings-group__head">
                            <h2 class="admin-settings-group__title">{{ $template['label'] }}</h2>
                        </div>
                        <p class="admin-field__hint">Переменные: @foreach ($template['placeholders'] as $placeholder)<code>{{ '{' . $placeholder . '}' }}</code>@if (! $loop->last) @endif @endforeach</p>

                        <div class="admin-field">
                            <label class="admin-field__label" for="seo-template-{{ $type }}-title">Шаблон Title</label>
                            <input class="admin-input" id="seo-template-{{ $type }}-title" name="title_template[{{ $type }}]" type="text" maxlength="255"
                                   value="{{ old('title_template.' . $type, $template['title_template']) }}">
                        </div>

                        <div class="admin-field">
                            <label class="admin-field__label" for="seo-template-{{ $type }}-description">Шаблон Description</label>
                            <textarea class="admin-textarea" id="seo-template-{{ $type }}-description" name="description_template[{{ $type }}]" rows="2" maxlength="500">{{ old('description_template.' . $type, $template['description_template']) }}</textarea>
                        </div>

                        <div class="admin-field">
                            <span class="admin-field__label">Предпросмотр</span>
                            <div class="admin-seo-preview">
                                <strong>{{ $template['preview']['title'] }}</strong>
                                <span class="admin-cell-meta">{{ $template['preview']['description'] }}</span>
                            </div>
                        </div>
                    </section>
                @endforeach
            </div>

            <div class="admin-settings-actions">
                <button type="submit" class="admin-btn admin-btn--primary">
                    <x-admin.icon name="check" :size="18"/>Сохранить шаблоны
                </button>
            </div>
        </form>
    </section>
@endsection
