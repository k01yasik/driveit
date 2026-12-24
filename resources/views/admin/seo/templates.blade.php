@extends('layouts.admin')

@section('admin-title', 'SEO · Шаблоны')

@section('admin-actions')
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.seo.templates.preview') }}">
        <x-admin.icon name="eye" :size="20"/>
        Предпросмотр
    </a>
    <button type="submit" form="seo-templates-form" class="admin-btn admin-btn--primary">
        <x-admin.icon name="check" :size="20"/>
        Сохранить шаблоны
    </button>
@endsection

@section('content')
    <section class="admin-card admin-seo-card">
        @include('admin.seo._tabs')

        <form id="seo-templates-form" method="POST" action="{{ route('admin.seo.templates.update') }}">
            @csrf

            @if ($errors->any())
                <div class="admin-seo-alert">
                    <div class="admin-flash admin-flash--error" role="alert">
                        <strong>Шаблоны не сохранены:</strong>
                        <ul class="admin-seo-alert__list">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <div class="admin-settings-grid">
                @foreach (array_chunk($templates, 3, true) as $column)
                    <div class="admin-settings-col">
                        @foreach ($column as $type => $template)
                            <section class="admin-settings-group">
                                <div class="admin-settings-group__head">
                                    <h2 class="admin-settings-group__title">{{ $template['label'] }}</h2>
                                </div>

                                <div class="admin-field admin-seo-variables">
                                    <span class="admin-field__label">Переменные</span>
                                    <div class="admin-seo-placeholders">
                                        @foreach ($template['placeholders'] as $placeholder)
                                            <code class="admin-seo-placeholder">{{ '{' . $placeholder . '}' }}</code>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="admin-field">
                                    <label class="admin-field__label" for="seo-template-{{ $type }}-title">Шаблон Title</label>
                                    <input class="admin-input" id="seo-template-{{ $type }}-title" name="title_template[{{ $type }}]" type="text" maxlength="255"
                                           value="{{ old('title_template.' . $type, $template['title_template']) }}"
                                           @if ($errors->has('title_template.' . $type)) aria-invalid="true" @endif>
                                    @error('title_template.' . $type)
                                        <p class="admin-field__error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="admin-field">
                                    <label class="admin-field__label" for="seo-template-{{ $type }}-description">Шаблон Description</label>
                                    <textarea class="admin-textarea" id="seo-template-{{ $type }}-description" name="description_template[{{ $type }}]" rows="2" maxlength="500"
                                              @if ($errors->has('description_template.' . $type)) aria-invalid="true" @endif>{{ old('description_template.' . $type, $template['description_template']) }}</textarea>
                                    @error('description_template.' . $type)
                                        <p class="admin-field__error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="admin-field">
                                    <span class="admin-field__label">Предпросмотр</span>
                                    <div class="admin-seo-preview">
                                        <strong class="admin-seo-preview__title">{{ $template['preview']['title'] }}</strong>
                                        <span class="admin-seo-preview__description">{{ $template['preview']['description'] }}</span>
                                    </div>
                                </div>
                            </section>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </form>
    </section>
@endsection
