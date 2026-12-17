@php
    $carForm = $car ? 'car-'.$car->id : 'new-car';
    $values = old('car_form') === $carForm ? old() : ($car?->getAttributes() ?? []);
@endphp
<input type="hidden" name="car_form" value="{{ $carForm }}">
@foreach (['make' => 'Car make', 'model' => 'Car model'] as $field => $label)
    <label for="{{ $carForm }}-{{ $field }}">{{ __($label) }}</label>
    <input id="{{ $carForm }}-{{ $field }}" name="{{ $field }}" maxlength="100" value="{{ $values[$field] ?? '' }}" required>
@endforeach
<label for="{{ $carForm }}-year">{{ __('Year') }}</label>
<input id="{{ $carForm }}-year" name="year" type="number" min="1886" max="{{ now()->year + 1 }}" value="{{ $values['year'] ?? '' }}">
<label for="{{ $carForm }}-body">Кузов</label>
<input id="{{ $carForm }}-body" name="body" maxlength="50" value="{{ $values['body'] ?? '' }}">
<label for="{{ $carForm }}-engine">Объём двигателя, л</label>
<input id="{{ $carForm }}-engine" name="engine_volume" type="number" step="0.1" min="0.5" max="20" value="{{ $values['engine_volume'] ?? '' }}">
<label for="{{ $carForm }}-power">Мощность, л.с.</label>
<input id="{{ $carForm }}-power" name="power_hp" type="number" min="1" max="2000" value="{{ $values['power_hp'] ?? '' }}">
<label for="{{ $carForm }}-primary">
    <input type="hidden" name="is_primary" value="0">
    <input id="{{ $carForm }}-primary" name="is_primary" type="checkbox" value="1" @checked(!empty($values['is_primary']))>
    Основной автомобиль
</label>
<label for="{{ $carForm }}-album">{{ __('Photo album') }}</label>
<select id="{{ $carForm }}-album" name="album_id" class="browser-default">
    <option value="">{{ __('No album') }}</option>
    @foreach ($albums as $album)
        <option value="{{ $album->id }}" @selected((string) ($values['album_id'] ?? '') === (string) $album->id)>{{ $album->name }}</option>
    @endforeach
</select>
