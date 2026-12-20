@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @php
        $username = $user['username'];
    @endphp
    <div class="rd-container">
        <div class="rd-author-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('user.profile', ['username' => $username]) }}">Профиль</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Напоминания о ТО</span>
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>{{ __('Maintenance reminders') }}</h1>
                    <p class="rd-section-head__sub">Пробег и сроки обслуживания автомобилей из гаража.</p>
                </div>
                <div class="rd-section-head__sort">
                    <a class="rd-btn rd-btn--outline rd-btn--sm" href="{{ route('user.settings', ['username' => $username]) }}">
                        <x-rd.icon name="gear" /> Настройки гаража
                    </a>
                </div>
            </div>

            @if ($errors->any())
                <ul class="rd-settings-alert rd-settings-alert--error" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            @forelse ($cars as $car)
                <article class="rd-settings-card rd-maint-car" data-maint-car>
                    <header class="rd-settings-card__head">
                        <div>
                            <h2>{{ $car->make }} {{ $car->model }} @if ($car->year) ({{ $car->year }}) @endif</h2>
                            <p>Текущий пробег и напоминания о техобслуживании.</p>
                        </div>
                    </header>

                    @php($odometerForm = 'odometer-'.$car->id)
                    <form class="rd-maint-odometer" method="POST" action="{{ route('user.maintenance.odometer', [$username, $car->id]) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="maintenance_form" value="{{ $odometerForm }}">
                        <div class="rd-field">
                            <label for="{{ $odometerForm }}">{{ __('Current odometer (km)') }}</label>
                            <input id="{{ $odometerForm }}" name="odometer_km" type="number" min="0" max="9999999"
                                   value="{{ old('maintenance_form') === $odometerForm ? old('odometer_km') : $car->odometer_km }}" required>
                        </div>
                        <button class="rd-btn rd-btn--outline rd-btn--sm" type="submit">{{ __('Update odometer') }}</button>
                    </form>

                    @php($newForm = 'new-reminder-'.$car->id)
                    <details class="rd-car-add rd-maint-add" data-maint-add @if (old('maintenance_form') === $newForm) open @endif>
                        <summary><x-rd.icon name="plus" /> {{ __('Add maintenance reminder') }}</summary>
                        <p class="rd-field__hint">{{ __('Set a date, an odometer reading, or both. The reminder is due when either is reached.') }}</p>
                        <form class="rd-settings-form rd-settings-form--car" method="POST" action="{{ route('user.maintenance.store', [$username, $car->id]) }}">
                            @csrf
                            @include('user.maintenance.fields', ['formId' => $newForm, 'reminder' => null])
                            <div class="rd-settings-form__actions">
                                <button class="rd-btn rd-btn--primary" type="submit">{{ __('Add maintenance reminder') }}</button>
                            </div>
                        </form>
                    </details>

                    <ul class="rd-maint-list">
                        @forelse ($car->maintenanceReminders as $reminder)
                            <li class="rd-maint-reminder" data-maint-reminder>
                                <div class="rd-maint-reminder__head">
                                    <h3>{{ $reminder->title }}</h3>
                                    @if ($reminder->completed_at)
                                        <span class="rd-maint-status rd-maint-status--completed">{{ __('Completed on :date', ['date' => $reminder->completed_at->format('d.m.Y')]) }}</span>
                                    @elseif ($dueReminderIds->has($reminder->id))
                                        <strong class="rd-maint-status rd-maint-status--due">{{ __('Maintenance due now') }}</strong>
                                    @else
                                        <span class="rd-maint-status rd-maint-status--planned">{{ __('Maintenance planned') }}</span>
                                    @endif
                                </div>
                                @if ($reminder->due_on)
                                    <p class="rd-maint-reminder__meta">{{ __('Due date') }} <time datetime="{{ $reminder->due_on->toDateString() }}">{{ $reminder->due_on->format('d.m.Y') }}</time></p>
                                @endif
                                @if ($reminder->due_odometer_km !== null)
                                    <p class="rd-maint-reminder__meta">{{ __('Due odometer (km)') }} {{ number_format($reminder->due_odometer_km, 0, '', ' ') }}</p>
                                @endif

                                <div class="rd-maint-actions">
                                    @unless ($reminder->completed_at)
                                        <form method="POST" action="{{ route('user.maintenance.complete', [$username, $reminder->id]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="rd-btn rd-btn--outline rd-btn--sm" type="submit">{{ __('Complete maintenance') }}</button>
                                        </form>
                                    @endunless
                                    <form method="POST" action="{{ route('user.maintenance.destroy', [$username, $reminder->id]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rd-btn rd-btn--outline rd-btn--sm rd-btn--danger" type="submit">{{ __('Delete maintenance reminder') }}</button>
                                    </form>
                                </div>

                                @unless ($reminder->completed_at)
                                    @php($editForm = 'edit-reminder-'.$reminder->id)
                                    <details class="rd-maint-edit" data-maint-edit @if (old('maintenance_form') === $editForm) open @endif>
                                        <summary>{{ __('Edit maintenance reminder') }}</summary>
                                        <form class="rd-settings-form" method="POST" action="{{ route('user.maintenance.update', [$username, $reminder->id]) }}">
                                            @csrf
                                            @method('PATCH')
                                            @include('user.maintenance.fields', ['formId' => $editForm])
                                            <div class="rd-settings-form__actions">
                                                <button class="rd-btn rd-btn--primary" type="submit">{{ __('Save maintenance reminder') }}</button>
                                            </div>
                                        </form>
                                    </details>
                                @endunless
                            </li>
                        @empty
                            <li class="rd-maint-list__empty">{{ __('No maintenance reminders yet') }}</li>
                        @endforelse
                    </ul>
                </article>
            @empty
                <div class="rd-friends-empty" data-maint-empty>
                    <span class="rd-friends-empty__icon"><x-rd.icon name="car" /></span>
                    <h2>В гараже пока нет автомобилей</h2>
                    <p>Добавьте машину в настройках профиля — тогда можно будет вести напоминания о ТО.</p>
                    <a class="rd-btn rd-btn--primary" href="{{ route('user.settings', ['username' => $username]) }}">{{ __('Add a car in your garage first') }}</a>
                </div>
            @endforelse
        </div>
    </div>
@endsection
