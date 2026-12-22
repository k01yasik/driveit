@extends('layouts.admin')

@section('admin-title', 'Модерация')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1 class="admin-page-title">Модерация</h1>
            <p class="admin-page-subtitle">Все очереди проверки контента в одном месте.</p>
        </div>
    </div>

    <div class="admin-kpi-grid">
        @foreach ($sections as $section)
            <section class="admin-panel" aria-labelledby="moderation-{{ $section['key'] }}-heading">
                <div class="admin-panel__head">
                    <h2 class="admin-panel__title" id="moderation-{{ $section['key'] }}-heading">{{ $section['label'] }}</h2>
                    <span class="admin-badge admin-badge--warning">{{ $section['count'] }}</span>
                </div>
                <p class="admin-panel__text">{{ $section['description'] }}</p>
                <a class="admin-btn admin-btn--secondary admin-btn--sm" href="{{ $section['href'] }}">
                    Перейти к разделу
                </a>
            </section>
        @endforeach
    </div>
@endsection
