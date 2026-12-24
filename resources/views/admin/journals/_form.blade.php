<form method="POST" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="admin-card__body">
        <div class="admin-row-2">
            <div class="admin-field">
                <label class="admin-field__label" for="journal-owner">Владелец</label>
                <div class="admin-select">
                    <select id="journal-owner" name="owner_id" required>
                        @foreach ($owners as $ownerId => $ownerName)
                            <option value="{{ $ownerId }}" @selected((int) old('owner_id', $car->user_id) === (int) $ownerId)>{{ $ownerName }}</option>
                        @endforeach
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>
            <div class="admin-field">
                <label class="admin-field__label" for="journal-status">Статус</label>
                <div class="admin-select">
                    <select id="journal-status" disabled>
                        @foreach ($statusOptions as $value => [$label, $tone])
                            <option value="{{ $value }}" @selected(old('journal_status', $car->journal_status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-admin.icon name="chevron-down" :size="18"/>
                </div>
            </div>
        </div>

        <div class="admin-row-2">
            <div class="admin-field">
                <label class="admin-field__label" for="journal-make">Марка</label>
                <input class="admin-input" id="journal-make" name="make" type="text" maxlength="100" required
                       value="{{ old('make', $car->make) }}">
            </div>
            <div class="admin-field">
                <label class="admin-field__label" for="journal-model">Модель</label>
                <input class="admin-input" id="journal-model" name="model" type="text" maxlength="100" required
                       value="{{ old('model', $car->model) }}">
            </div>
        </div>

        <div class="admin-row-2">
            <div class="admin-field">
                <label class="admin-field__label" for="journal-year">Год выпуска</label>
                <input class="admin-input" id="journal-year" name="year" type="number" min="1900" max="2100"
                       value="{{ old('year', $car->year) }}">
            </div>
            <div class="admin-field">
                <label class="admin-field__label" for="journal-odometer">Пробег, км</label>
                <input class="admin-input" id="journal-odometer" name="odometer_km" type="number" min="0" max="2000000"
                       value="{{ old('odometer_km', $car->odometer_km) }}">
            </div>
        </div>
    </div>

    <div class="admin-card__foot">
        <button type="submit" class="admin-btn admin-btn--primary">
            <x-admin.icon name="check" :size="18"/>{{ $submitLabel }}
        </button>
    </div>
</form>
