@extends('layouts.admin')

@section('admin-title', 'Новый маршрут')

@section('content')
    <section class="admin-card admin-content-card">
        <form method="POST" action="{{ route('admin.routes.store') }}" class="admin-form">
            @csrf
            <input type="hidden" name="category" value="{{ $routeCategoryId }}">
            <input type="hidden" name="publication" value="keep">

            <div class="admin-field">
                <label class="admin-field__label" for="route-name">Название маршрута</label>
                <input class="admin-input" id="route-name" name="name" type="text" value="{{ old('name') }}" required>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="route-caption">Анонс</label>
                <textarea class="admin-textarea" id="route-caption" name="caption" rows="3" required>{{ old('caption') }}</textarea>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="route-body">Описание</label>
                <textarea class="admin-textarea" id="route-body" name="body" rows="8" required>{{ old('body') }}</textarea>
            </div>

            <div class="admin-field">
                <label class="admin-field__label" for="route-image">Обложка (URL)</label>
                <input class="admin-input" id="route-image" name="image_path" type="url" value="{{ old('image_path') }}">
            </div>

            <h2 class="admin-panel__title">Характеристики маршрута</h2>
            <div class="admin-row-2">
                <div class="admin-field">
                    <label class="admin-field__label" for="route-start">Начальная точка</label>
                    <input class="admin-input" id="route-start" name="start_location" type="text" value="{{ old('start_location') }}">
                </div>
                <div class="admin-field">
                    <label class="admin-field__label" for="route-end">Конечная точка</label>
                    <input class="admin-input" id="route-end" name="end_location" type="text" value="{{ old('end_location') }}">
                </div>
            </div>
            <div class="admin-row-2">
                <div class="admin-field">
                    <label class="admin-field__label" for="route-distance">Расстояние, км</label>
                    <input class="admin-input" id="route-distance" name="distance_km" type="number" min="0" value="{{ old('distance_km') }}">
                </div>
                <div class="admin-field">
                    <label class="admin-field__label" for="route-duration">Время в пути, минут</label>
                    <input class="admin-input" id="route-duration" name="duration_minutes" type="number" min="0" value="{{ old('duration_minutes') }}">
                </div>
            </div>
            <div class="admin-row-2">
                <div class="admin-field">
                    <label class="admin-field__label" for="route-region">Регион</label>
                    <input class="admin-input" id="route-region" name="region" type="text" value="{{ old('region') }}">
                </div>
                <div class="admin-field">
                    <label class="admin-field__label" for="route-road-type">Тип дороги</label>
                    <select class="admin-input" id="route-road-type" name="road_type">
                        <option value="">—</option>
                        @foreach ($roadTypeOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('road_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="admin-field">
                <label class="admin-field__label" for="route-coordinates">Координаты (lat,lng;lat,lng)</label>
                <textarea class="admin-textarea" id="route-coordinates" name="coordinates" rows="2" placeholder="55.75,37.62;55.79,49.12">{{ old('coordinates') }}</textarea>
            </div>

            <div class="admin-settings-actions">
                <button type="submit" class="admin-btn admin-btn--primary">Сохранить маршрут</button>
                <a class="admin-btn admin-btn--secondary" href="{{ route('admin.routes') }}">Отмена</a>
            </div>
        </form>
    </section>
@endsection
