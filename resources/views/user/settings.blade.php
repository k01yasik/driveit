@extends('layouts.rd', ['hideHero' => true])

@section('content')
    @php
        $username = $user['username'];
        $profile = $user['profile'] ?? [];
        $public = (bool) ($profile['public'] ?? false);
    @endphp
    <div class="rd-container">
        <div class="rd-settings-page">
            <nav class="rd-friends-crumbs" aria-label="Навигация">
                <a href="{{ route('user.profile', ['username' => $username]) }}">Профиль</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Настройки</span>
            </nav>

            <div class="rd-section-head">
                <div>
                    <h1>Настройки</h1>
                    <p class="rd-section-head__sub">Профиль, гараж и видимость для других пользователей.</p>
                </div>
                <div class="rd-section-head__sort">
                    <a class="rd-btn rd-btn--outline rd-btn--sm" href="{{ route('user.profile', ['username' => $username]) }}">
                        Открыть профиль
                    </a>
                </div>
            </div>

            <nav class="rd-settings-nav" aria-label="Разделы настроек">
                <a class="rd-settings-nav__item" href="#profile">Профиль</a>
                <a class="rd-settings-nav__item" href="#garage">Гараж</a>
                <a class="rd-settings-nav__item" href="#visibility">Видимость</a>
                <a class="rd-settings-nav__item" href="#notifications">Уведомления</a>
            </nav>

            {{-- Профиль --}}
            <section class="rd-settings-card" id="profile" aria-labelledby="settings-profile-title">
                <header class="rd-settings-card__head">
                    <div>
                        <h2 id="settings-profile-title">Профиль</h2>
                        <p>Так вас видят другие пользователи в карточке профиля и публикациях.</p>
                    </div>
                </header>

                @if (session('profileSaved'))
                    <p class="rd-settings-alert rd-settings-alert--success" role="status" data-settings-saved>Профиль сохранён</p>
                @endif

                <form class="rd-settings-form" method="POST" action="{{ route('user.profile.update', ['username' => $username]) }}">
                    @csrf
                    @method('PATCH')

                    <div class="rd-settings-grid">
                        @foreach (['first_name' => 'Имя', 'last_name' => 'Фамилия', 'city' => 'Город'] as $field => $label)
                            <div class="rd-field">
                                <label for="{{ $field }}">{{ $label }}</label>
                                <input id="{{ $field }}" name="{{ $field }}" maxlength="100"
                                       value="{{ old($field, $profile[$field] ?? '') }}"
                                       @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                                @error($field)
                                    <p class="rd-field__error" id="{{ $field }}-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    <div class="rd-field">
                        <label for="about">О себе</label>
                        <textarea id="about" name="about" rows="4" maxlength="2000"
                                  @error('about') aria-invalid="true" aria-describedby="about-error" @enderror>{{ old('about', $profile['about'] ?? '') }}</textarea>
                        @error('about')
                            <p class="rd-field__error" id="about-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="rd-settings-grid">
                        <div class="rd-field">
                            <label for="interests">Интересы</label>
                            <textarea id="interests" name="interests" rows="3" maxlength="500"
                                      @error('interests') aria-invalid="true" aria-describedby="interests-error" @enderror>{{ old('interests', $profile['interests'] ?? '') }}</textarea>
                            @error('interests')
                                <p class="rd-field__error" id="interests-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="rd-field">
                            <label for="favorite_car">Любимый автомобиль</label>
                            <input id="favorite_car" name="favorite_car" maxlength="100"
                                   value="{{ old('favorite_car', $profile['favorite_car'] ?? '') }}"
                                   @error('favorite_car') aria-invalid="true" aria-describedby="favorite_car-error" @enderror>
                            @error('favorite_car')
                                <p class="rd-field__error" id="favorite_car-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <fieldset class="rd-settings-fieldset">
                        <legend>Ссылки на соцсети</legend>
                        <p class="rd-field__hint">Полные адреса с https:// — они показываются в карточке профиля.</p>
                        <div class="rd-settings-grid">
                            @foreach (['vk_url' => ['ВКонтакте', 'https://vk.com/...'], 'telegram_url' => ['Telegram', 'https://t.me/...'], 'youtube_url' => ['YouTube', 'https://youtube.com/@...']] as $field => [$label, $placeholder])
                                <div class="rd-field">
                                    <label for="{{ $field }}">{{ $label }}</label>
                                    <input id="{{ $field }}" name="{{ $field }}" type="url" maxlength="255" placeholder="{{ $placeholder }}"
                                           value="{{ old($field, $profile[$field] ?? '') }}"
                                           @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                                    @error($field)
                                        <p class="rd-field__error" id="{{ $field }}-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="rd-settings-form__actions">
                        <button class="rd-btn rd-btn--primary" type="submit">Сохранить профиль</button>
                    </div>
                </form>
            </section>

            {{-- Гараж --}}
            <section class="rd-settings-card" id="garage" aria-labelledby="settings-garage-title">
                <header class="rd-settings-card__head">
                    <div>
                        <h2 id="settings-garage-title">Гараж</h2>
                        <p>Автомобили в профиле и напоминания о техобслуживании.</p>
                    </div>
                    <a class="rd-btn rd-btn--outline rd-btn--sm" href="{{ route('user.maintenance.index', ['username' => $username]) }}">
                        <x-rd.icon name="wrench" /> Напоминания о ТО
                    </a>
                </header>

                @if ($cars->isEmpty())
                    <div class="rd-settings-empty" data-garage-empty>
                        <span class="rd-friends-empty__icon"><x-rd.icon name="car" /></span>
                        <h3>В гараже пока нет автомобилей</h3>
                        <p>Добавьте машину — она появится в профиле, а для неё можно будет вести напоминания о ТО.</p>
                    </div>
                @else
                    <div class="rd-cars">
                        @foreach ($cars as $car)
                            @php
                                $carForm = 'car-'.$car->id;
                                $carTitle = trim($car->make.' '.$car->model).($car->year ? ' ('.$car->year.')' : '');
                                $carAlbum = $car->album && !$car->album->isPostAlbum() ? $car->album : null;
                            @endphp
                            <article class="rd-car-card" data-car-card>
                                <div class="rd-car-card__head">
                                    <div class="rd-car-card__title-wrap">
                                        <h3 class="rd-car-card__title">{{ $carTitle }}</h3>
                                        @if ($car->is_primary)
                                            <span class="rd-badge rd-badge--primary" data-car-primary>Основной</span>
                                        @endif
                                    </div>
                                    <form method="POST" action="{{ route('user.garage.destroy', ['username' => $username, 'car' => $car->id]) }}"
                                          data-confirm-submit
                                          data-confirm="Удалить автомобиль {{ $carTitle }} из гаража?">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rd-btn rd-btn--outline rd-btn--sm rd-btn--danger" type="submit">
                                            <x-rd.icon name="trash" /> Удалить
                                        </button>
                                    </form>
                                </div>

                                @php
                                    $specs = [];
                                    if ($car->body) {
                                        $specs['Кузов'] = $car->body;
                                    }
                                    if ($car->engine_volume) {
                                        $specs['Двигатель'] = rtrim(rtrim(number_format((float) $car->engine_volume, 1, '.', ''), '0'), '.').' л';
                                    }
                                    if ($car->power_hp) {
                                        $specs['Мощность'] = $car->power_hp.' л.с.';
                                    }
                                @endphp
                                @if ($specs !== [] || $carAlbum)
                                    <dl class="rd-car-card__specs">
                                        @foreach ($specs as $label => $value)
                                            <div>
                                                <dt>{{ $label }}</dt>
                                                <dd>{{ $value }}</dd>
                                            </div>
                                        @endforeach
                                        @if ($carAlbum)
                                            <div>
                                                <dt>Фотоальбом</dt>
                                                <dd>
                                                    <a href="{{ route('user.albums.show', ['username' => $username, 'albumname' => $carAlbum->name]) }}">
                                                        {{ $carAlbum->name }}
                                                    </a>
                                                </dd>
                                            </div>
                                        @endif
                                    </dl>
                                @endif

                                <details class="rd-car-card__details" @if (old('car_form') === $carForm) open @endif>
                                    <summary>
                                        <span class="rd-car-card__edit-label rd-car-card__edit-label--closed">Редактировать автомобиль</span>
                                        <span class="rd-car-card__edit-label rd-car-card__edit-label--open">Свернуть</span>
                                    </summary>
                                    <form class="rd-settings-form rd-settings-form--car" method="POST"
                                          action="{{ route('user.garage.update', ['username' => $username, 'car' => $car->id]) }}">
                                        @csrf
                                        @method('PATCH')
                                        @include('user.car-fields', ['car' => $car])
                                        <div class="rd-settings-form__actions">
                                            <button class="rd-btn rd-btn--primary" type="submit">Сохранить автомобиль</button>
                                        </div>
                                    </form>
                                </details>
                            </article>
                        @endforeach
                    </div>
                @endif

                <details class="rd-car-add" data-car-add @if ($cars->isEmpty() || old('car_form') === 'new-car') open @endif>
                    <summary><x-rd.icon name="plus" /> Добавить автомобиль</summary>
                    <form class="rd-settings-form rd-settings-form--car" method="POST"
                          action="{{ route('user.garage.store', ['username' => $username]) }}">
                        @csrf
                        @include('user.car-fields', ['car' => null])
                        <div class="rd-settings-form__actions">
                            <button class="rd-btn rd-btn--primary" type="submit">Добавить автомобиль</button>
                        </div>
                    </form>
                </details>
            </section>

            {{-- Видимость профиля --}}
            <section class="rd-settings-card" id="visibility" aria-labelledby="settings-visibility-title">
                <header class="rd-settings-card__head">
                    <div>
                        <h2 id="settings-visibility-title">Видимость профиля</h2>
                        <p>Публичный профиль виден всем в каталоге и поиске. Закрытый — только вам и друзьям.</p>
                    </div>
                    <span class="rd-badge {{ $public ? 'rd-badge--success' : 'rd-badge--muted' }}" data-visibility-status>
                        {{ $public ? 'Публичный' : 'Закрытый' }}
                    </span>
                </header>

                @if (session('visibilitySaved'))
                    <p class="rd-settings-alert rd-settings-alert--success" role="status" data-visibility-saved>Настройки видимости сохранены</p>
                @endif

                <form class="rd-visibility-form" method="POST" action="{{ route('user.settings.update', ['username' => $username]) }}" data-visibility-form>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="public" value="0">
                    <label class="rd-switch">
                        <input class="rd-switch__input" type="checkbox" name="public" value="1" @checked($public) data-visibility-input>
                        <span class="rd-switch__track" aria-hidden="true"></span>
                        <span class="rd-switch__label">Профиль открыт для всех</span>
                    </label>
                    <button class="rd-btn rd-btn--primary" type="submit" data-visibility-submit>Сохранить</button>
                </form>
                @error('public')
                    <p class="rd-field__error" role="alert">{{ $message }}</p>
                @enderror
            </section>

            {{-- Индивидуальные предпочтения уведомлений --}}
            @php
                $prefs = auth()->user()?->notification_preferences ?? [];
                $prefEvents = [
                    'member_comment' => 'Комментарий к записи',
                    'member_reply' => 'Ответ на комментарий',
                    'member_mention' => 'Упоминание через @username',
                    'member_subscriber' => 'Заявка в друзья (новый подписчик)',
                ];
            @endphp
            <section class="rd-settings-card" id="notifications" aria-labelledby="settings-notifications-title">
                <header class="rd-settings-card__head">
                    <div>
                        <h2 id="settings-notifications-title">Уведомления</h2>
                        <p>Какие уведомления вы хотите получать на сайте и по почте.</p>
                    </div>
                </header>
                @if (session('notificationsSaved'))
                    <p class="rd-settings-alert rd-settings-alert--success" role="status">Настройки уведомлений сохранены</p>
                @endif
                <form method="POST" action="{{ route('user.settings.notifications', ['username' => $username]) }}">
                    @csrf
                    <table class="rd-table">
                        <thead><tr><th>Событие</th><th>На сайте</th><th>По почте</th></tr></thead>
                        <tbody>
                        @foreach ($prefEvents as $eventKey => $eventLabel)
                            <tr>
                                <td>{{ $eventLabel }}</td>
                                <td>
                                    <input type="hidden" name="prefs[{{ $eventKey }}][site]" value="0">
                                    <input type="checkbox" name="prefs[{{ $eventKey }}][site]" value="1"
                                           @checked((bool) ($prefs[$eventKey]['site'] ?? true))>
                                </td>
                                <td>
                                    <input type="hidden" name="prefs[{{ $eventKey }}][mail]" value="0">
                                    <input type="checkbox" name="prefs[{{ $eventKey }}][mail]" value="1"
                                           @checked((bool) ($prefs[$eventKey]['mail'] ?? false))>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    <button class="rd-btn rd-btn--primary" type="submit">Сохранить уведомления</button>
                </form>
            </section>
        </div>
    </div>
@endsection
