@extends('layouts.admin')

@section('admin-title', 'Настройки')

@section('admin-actions')
    <span class="admin-dirty-hint" data-dirty-hint hidden>Есть несохранённые изменения</span>
    <button type="button" class="admin-btn admin-btn--secondary" onclick="window.history.back()">Отмена</button>
    <button type="submit" form="settings-form" class="admin-btn admin-btn--primary">
        <x-admin.icon name="check" :size="20"/>
        Сохранить изменения
    </button>
@endsection

@section('content')
    @php
        $settingsTabs = [
            ['label' => 'Общие', 'route' => 'admin.settings'],
            ['label' => 'Публикации', 'route' => 'admin.settings.publications'],
            ['label' => 'Модерация', 'route' => 'admin.settings.moderation'],
            ['label' => 'Уведомления', 'route' => 'admin.settings.notifications'],
            ['label' => 'Безопасность', 'route' => 'admin.settings.security'],
            ['label' => 'Интеграции', 'route' => 'admin.settings.integrations'],
        ];
        $settingsTabs = array_map(static fn (array $tab): array => [
            'label' => $tab['label'],
            'href' => route($tab['route']),
            'active' => request()->routeIs($tab['route']),
        ], $settingsTabs);
    @endphp

    <section class="admin-card admin-settings-card">
        <x-admin.tabs :tabs="$settingsTabs" label="Настройки"/>
        <p class="admin-field__hint admin-settings-hint">Изменения вступают в силу после нажатия «Сохранить изменения».</p>
        <form id="settings-form" method="POST" action="{{ route('admin.settings.update', ['tab' => $currentTab ?? 'general']) }}" enctype="multipart/form-data" data-dirty-guard>
            @csrf
            @yield('settings-content')
        </form>
    </section>
@endsection
