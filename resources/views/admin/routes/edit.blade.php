@extends('layouts.admin')

@section('admin-title', 'Маршрут: ' . ($post->name ?: $post->title))

@section('admin-actions')
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.routes') }}">
        <x-admin.icon name="arrow-left" :size="20"/>К списку маршрутов
    </a>
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.posts.edit', ['id' => $post->id]) }}">
        <x-admin.icon name="pencil" :size="20"/>Редактировать текст
    </a>
    @if ($publicUrl)
        <a class="admin-btn admin-btn--primary" href="{{ $publicUrl }}" target="_blank" rel="noopener">
            <x-admin.icon name="eye" :size="20"/>Открыть на сайте
        </a>
    @endif
@endsection

@section('content')
    <div class="admin-grid admin-grid--split">
        <section class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Характеристики маршрута</h2>
                    <p class="admin-card__sub">{{ $post->name ?: $post->title }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.routes.update', ['id' => $post->id]) }}">
                @csrf
                <div class="admin-card__body">
                <div class="admin-row-2">
                    <div class="admin-field">
                        <label class="admin-field__label" for="route-start">Начальная точка</label>
                        <input class="admin-input" id="route-start" name="start_location" type="text" maxlength="255"
                               value="{{ old('start_location', $route?->start_location) }}">
                    </div>
                    <div class="admin-field">
                        <label class="admin-field__label" for="route-end">Конечная точка</label>
                        <input class="admin-input" id="route-end" name="end_location" type="text" maxlength="255"
                               value="{{ old('end_location', $route?->end_location) }}">
                    </div>
                </div>

                <div class="admin-row-2">
                    <div class="admin-field">
                        <label class="admin-field__label" for="route-distance">Длина, км</label>
                        <input class="admin-input" id="route-distance" name="distance_km" type="number" min="0" max="20000"
                               value="{{ old('distance_km', $route?->distance_km) }}">
                    </div>
                    <div class="admin-field">
                        <label class="admin-field__label" for="route-duration">Время в пути, минут</label>
                        <input class="admin-input" id="route-duration" name="duration_minutes" type="number" min="0" max="20000"
                               value="{{ old('duration_minutes', $route?->duration_minutes) }}">
                    </div>
                </div>

                <div class="admin-row-2">
                    <div class="admin-field">
                        <label class="admin-field__label" for="route-region">Регион</label>
                        <input class="admin-input" id="route-region" name="region" type="text" maxlength="100"
                               value="{{ old('region', $route?->region) }}">
                    </div>
                    <div class="admin-field">
                        <label class="admin-field__label" for="route-road-type">Тип дороги</label>
                        <div class="admin-select">
                            <select id="route-road-type" name="road_type">
                                <option value="">Не указан</option>
                                @foreach ($roadTypeOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('road_type', $route?->road_type) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-admin.icon name="chevron-down" :size="18"/>
                        </div>
                    </div>
                </div>

                <div class="admin-field">
                    <label class="admin-field__label" for="route-coordinates">Координаты</label>
                    <textarea class="admin-textarea" id="route-coordinates" name="coordinates" rows="2" maxlength="2000"
                              placeholder="55.75,37.62;55.79,49.12">{{ old('coordinates', $route?->coordinates) }}</textarea>
                    <p class="admin-field__hint">Точки через «;», внутри точки широта и долгота через запятую.</p>
                </div>

                </div>
                <div class="admin-card__foot">
                    <button type="submit" class="admin-btn admin-btn--primary">
                        <x-admin.icon name="check" :size="18"/>Сохранить характеристики
                    </button>
                </div>
            </form>
        </section>

        <section class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Публикация</h2>
                    <p class="admin-card__sub">Автор: {{ trim(((string) ($post->user?->profile?->first_name ?? '')) . ' ' . ((string) ($post->user?->profile?->last_name ?? ''))) ?: $post->user?->username }}</p>
                </div>
                <x-admin.badge :tone="$statusTone">{{ $statusLabel }}</x-admin.badge>
            </div>

            <div class="admin-card__body">
            <dl class="admin-kv">
                <div class="admin-kv__row">
                    <dt>Модерация</dt>
                    <dd><x-admin.badge :tone="$moderationTone">{{ $moderationLabel }}</x-admin.badge></dd>
                </div>
                <div class="admin-kv__row">
                    <dt>Слаг</dt>
                    <dd>{{ $post->slug }}</dd>
                </div>
                <div class="admin-kv__row">
                    <dt>Обновлён</dt>
                    <dd>{{ \Illuminate\Support\Carbon::parse($post->getRawOriginal('updated_at'))->format('d.m.Y H:i') }}</dd>
                </div>
            </dl>
            </div>

            <div class="admin-card__foot">
                <div class="admin-report-actions">
                @if ($post->moderation_status === \App\Post::MODERATION_PENDING)
                    <form method="POST" action="{{ route('admin.posts.moderation', ['id' => $post->id]) }}">
                        @csrf
                        <input type="hidden" name="action" value="approve">
                        <button type="submit" class="admin-btn admin-btn--primary">Одобрить</button>
                    </form>
                    <form class="admin-report-form" method="POST" action="{{ route('admin.posts.moderation', ['id' => $post->id]) }}">
                        @csrf
                        <input type="hidden" name="action" value="reject">
                        <label class="admin-field" for="route-reject-reason">Причина отклонения</label>
                        <input class="admin-input" id="route-reject-reason" name="reason" type="text" required>
                        <button type="submit" class="admin-btn admin-btn--secondary admin-btn--danger">Отклонить</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.posts.moderation', ['id' => $post->id]) }}">
                        @csrf
                        <input type="hidden" name="action" value="submit">
                        <button type="submit" class="admin-btn admin-btn--secondary">Отправить на проверку</button>
                    </form>
                @endif

                @if ($post->archived_at !== null)
                    <form method="POST" action="{{ route('admin.posts.restore', ['id' => $post->id]) }}">
                        @csrf
                        @method('PUT')
                        <button type="submit" class="admin-btn admin-btn--secondary">Восстановить из архива</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.posts.archive', ['id' => $post->id]) }}">
                        @csrf
                        @method('PUT')
                        <button type="submit" class="admin-btn admin-btn--secondary">В архив</button>
                    </form>
                @endif
                </div>
            </div>
        </section>
    </div>
@endsection
