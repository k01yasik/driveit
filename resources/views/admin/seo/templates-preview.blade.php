@extends('layouts.admin')

@section('admin-title', 'Предпросмотр SEO-шаблонов')

@section('admin-actions')
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.seo.templates') }}">
        <x-admin.icon name="arrow-left" :size="20"/>
        К шаблонам
    </a>
@endsection

@section('content')
    <section class="admin-card admin-seo-card">
        <div class="admin-settings-grid">
            @foreach (array_chunk($samples, 3, true) as $column)
                <div class="admin-settings-col">
                    @foreach ($column as $type => $sample)
                        <section class="admin-settings-group">
                            <div class="admin-settings-group__head">
                                <h2 class="admin-settings-group__title">{{ $sample['label'] }}</h2>
                            </div>

                            <div class="admin-seo-preview">
                                <strong class="admin-seo-preview__title">{{ $sample['preview']['title'] ?? '' }}</strong>
                                <span class="admin-seo-preview__description">{{ $sample['preview']['description'] ?? '' }}</span>
                            </div>
                        </section>
                    @endforeach
                </div>
            @endforeach
        </div>
    </section>
@endsection
