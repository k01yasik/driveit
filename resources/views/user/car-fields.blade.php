@php
    $carForm = $car ? 'car-'.$car->id : 'new-car';
    $values = old('car_form') === $carForm ? old() : ($car?->getAttributes() ?? []);
    $isActiveForm = old('car_form') === $carForm;
    $errorFor = fn (string $field): bool => $isActiveForm && $errors->has($field);
@endphp
<input type="hidden" name="car_form" value="{{ $carForm }}">

<div class="rd-settings-grid rd-settings-grid--car">
    @foreach (['make' => 'Марка', 'model' => 'Модель', 'year' => 'Год выпуска'] as $field => $label)
        <div class="rd-field">
            <label for="{{ $carForm }}-{{ $field }}">{{ $label }}</label>
            @if ($field === 'year')
                <input id="{{ $carForm }}-{{ $field }}" name="{{ $field }}" type="number" min="1886" max="{{ now()->year + 1 }}"
                       value="{{ $values[$field] ?? '' }}"
                       @if ($errorFor($field)) aria-invalid="true" aria-describedby="{{ $carForm }}-{{ $field }}-error" @endif>
            @else
                <input id="{{ $carForm }}-{{ $field }}" name="{{ $field }}" maxlength="100" required
                       value="{{ $values[$field] ?? '' }}"
                       @if ($errorFor($field)) aria-invalid="true" aria-describedby="{{ $carForm }}-{{ $field }}-error" @endif>
            @endif
            @if ($errorFor($field))
                <p class="rd-field__error" id="{{ $carForm }}-{{ $field }}-error" role="alert">{{ $errors->first($field) }}</p>
            @endif
        </div>
    @endforeach
</div>

<div class="rd-settings-grid rd-settings-grid--car">
    <div class="rd-field">
        <label for="{{ $carForm }}-body">Кузов</label>
        <input id="{{ $carForm }}-body" name="body" maxlength="50" value="{{ $values['body'] ?? '' }}"
               placeholder="Седан, универсал…"
               @if ($errorFor('body')) aria-invalid="true" aria-describedby="{{ $carForm }}-body-error" @endif>
        @if ($errorFor('body'))
            <p class="rd-field__error" id="{{ $carForm }}-body-error" role="alert">{{ $errors->first('body') }}</p>
        @endif
    </div>
    <div class="rd-field">
        <label for="{{ $carForm }}-engine">Объём двигателя, л</label>
        <input id="{{ $carForm }}-engine" name="engine_volume" type="number" step="0.1" min="0.5" max="20"
               value="{{ $values['engine_volume'] ?? '' }}"
               @if ($errorFor('engine_volume')) aria-invalid="true" aria-describedby="{{ $carForm }}-engine_volume-error" @endif>
        @if ($errorFor('engine_volume'))
            <p class="rd-field__error" id="{{ $carForm }}-engine_volume-error" role="alert">{{ $errors->first('engine_volume') }}</p>
        @endif
    </div>
    <div class="rd-field">
        <label for="{{ $carForm }}-power">Мощность, л.с.</label>
        <input id="{{ $carForm }}-power" name="power_hp" type="number" min="1" max="2000"
               value="{{ $values['power_hp'] ?? '' }}"
               @if ($errorFor('power_hp')) aria-invalid="true" aria-describedby="{{ $carForm }}-power_hp-error" @endif>
        @if ($errorFor('power_hp'))
            <p class="rd-field__error" id="{{ $carForm }}-power_hp-error" role="alert">{{ $errors->first('power_hp') }}</p>
        @endif
    </div>
</div>

<div class="rd-settings-grid rd-settings-grid--car">
    <div class="rd-field">
        <label for="{{ $carForm }}-album">Фотоальбом</label>
        <select id="{{ $carForm }}-album" name="album_id"
                @if ($errorFor('album_id')) aria-invalid="true" aria-describedby="{{ $carForm }}-album_id-error" @endif>
            <option value="">Без альбома</option>
            @foreach ($albums as $album)
                <option value="{{ $album->id }}" @selected((string) ($values['album_id'] ?? '') === (string) $album->id)>{{ $album->name }}</option>
            @endforeach
        </select>
        @if ($errorFor('album_id'))
            <p class="rd-field__error" id="{{ $carForm }}-album_id-error" role="alert">{{ $errors->first('album_id') }}</p>
        @endif
    </div>
    <div class="rd-field rd-field--checkbox">
        <label class="rd-checkbox" for="{{ $carForm }}-primary">
            <input type="hidden" name="is_primary" value="0">
            <input id="{{ $carForm }}-primary" name="is_primary" type="checkbox" value="1" @checked(!empty($values['is_primary']))>
            <span>Основной автомобиль</span>
        </label>
        <p class="rd-field__hint">Показывается первым в профиле и используется для напоминаний о ТО.</p>
    </div>
</div>
