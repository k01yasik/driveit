@extends('layouts.admin')

@section('admin-title', 'Настройки')

@section('admin-actions')
    <button type="button" class="admin-btn admin-btn--secondary">Отмена</button>
    <button type="button" class="admin-btn admin-btn--primary">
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
        @yield('settings-content')
    </section>
@endsection
