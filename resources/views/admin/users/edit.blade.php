@extends('layouts.admin')

@section('admin-title', 'Редактирование пользователя')

@section('content')
    <section class="admin-card admin-user-form">
        <form method="POST" action="{{ route('admin.user.update', ['username' => $target->username]) }}" class="admin-form">
            @csrf @method('PUT')
            <div class="admin-user-form__head">
                <span class="admin-user-form__badge" aria-hidden="true">
                    <x-admin.icon name="pencil" :size="22"/>
                </span>
                <div class="admin-user-form__head-text">
                    <h2 class="admin-panel__title">{{ $target->username }}</h2>
                    <p class="admin-user-form__sub">Учётная запись, роль и доступ</p>
                </div>
            </div>
            <div class="admin-user-form__grid">
                <div class="admin-row-2">
                    <div class="admin-field">
                        <label class="admin-field__label" for="edit-username">Логин</label>
                        <input class="admin-input" id="edit-username" name="username" type="text" value="{{ old('username', $target->username) }}" required>
                    </div>
                    <div class="admin-field">
                        <label class="admin-field__label" for="edit-email">Email</label>
                        <input class="admin-input" id="edit-email" name="email" type="email" value="{{ old('email', $target->email) }}" required>
                    </div>
                </div>
                <div class="admin-row-2">
                    <div class="admin-field">
                        <label class="admin-field__label" for="edit-role">Роль</label>
                        <div class="admin-select">
                            <select id="edit-role" name="role">
                                @foreach ($roleOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('role', $target->getRoleNames()->first() ?: 'user') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-admin.icon name="chevron-down" :size="18"/>
                        </div>
                    </div>
                    <div class="admin-field">
                        <label class="admin-field__label" for="edit-password">Новый пароль (необязательно)</label>
                        <input class="admin-input" id="edit-password" name="password" type="password" autocomplete="new-password">
                    </div>
                </div>
                <div class="admin-user-form__checks">
                    <input type="hidden" name="email_verified" value="0">
                    <label class="admin-check-label">
                        <input class="admin-check" type="checkbox" name="email_verified" value="1" @checked($target->email_verified_at !== null)>
                        Почта подтверждена
                    </label>
                    @if ($target->rip)
                        <input type="hidden" name="unban" value="0">
                        <label class="admin-check-label">
                            <input class="admin-check" type="checkbox" name="unban" value="1">
                            Разблокировать
                        </label>
                    @endif
                </div>
            </div>
            <div class="admin-user-form__footer">
                <button type="submit" class="admin-btn admin-btn--primary">Сохранить</button>
                <a href="{{ route('admin.users') }}" class="admin-btn admin-btn--secondary">К списку</a>
            </div>
        </form>

        <div class="admin-user-form__section">
            <h2 class="admin-panel__title">Действия</h2>
            <div class="admin-user-form__actions">
                @if ($target->email_verified_at === null)
                    <form method="POST" action="{{ route('admin.user.verify', ['username' => $target->username]) }}">
                        @csrf
                        <button type="submit" class="admin-btn admin-btn--secondary">Подтвердить email вручную</button>
                    </form>
                    <form method="POST" action="{{ route('admin.user.resend', ['username' => $target->username]) }}">
                        @csrf
                        <button type="submit" class="admin-btn admin-btn--secondary">Отправить письмо повторно</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('admin.user.reset-password', ['username' => $target->username]) }}">
                    @csrf
                    <button type="submit" class="admin-btn admin-btn--secondary">Сбросить пароль (письмом)</button>
                </form>
                @if ((int) $target->id !== (int) auth()->id())
                    <form method="POST" action="{{ route('admin.user.destroy', ['username' => $target->username]) }}"
                          onsubmit="return confirm('Удалить пользователя безвозвратно?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="admin-btn admin-btn--secondary">Удалить пользователя</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="admin-user-form__section">
            <h2 class="admin-panel__title">Активные сеансы</h2>
            @if (empty($sessions))
                <p class="admin-muted">Активных сеансов нет.</p>
            @else
                <table class="admin-table">
                    <thead><tr><th>Сеанс</th><th>Последняя активность</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($sessions as $session)
                        <tr>
                            <td><code>{{ \Illuminate\Support\Str::limit($session['id'], 16) }}</code> @if ($session['is_current']) (текущий) @endif</td>
                            <td>{{ \Illuminate\Support\Carbon::createFromTimestamp($session['last_activity'])->format('d.m.Y H:i') }}</td>
                            <td>
                                @if (! $session['is_current'])
                                    <form method="POST" action="{{ route('admin.sessions.destroy', ['session' => $session['id']]) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="admin-btn admin-btn--sm">Завершить</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <div class="admin-user-form__actions">
                    <form method="POST" action="{{ route('admin.user.sessions.destroy', ['username' => $target->username]) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="admin-btn admin-btn--secondary">Завершить все сеансы пользователя</button>
                    </form>
                </div>
            @endif
        </div>

        <div class="admin-user-form__section">
            <h2 class="admin-panel__title">История действий</h2>
            @forelse ($history as $entry)
                <p><code>{{ $entry->action }}</code> — {{ \Illuminate\Support\Carbon::parse($entry->created_at)->format('d.m.Y H:i') }} @if ($entry->moderator) · {{ $entry->moderator->username }} @endif</p>
            @empty
                <p class="admin-muted">Записей нет.</p>
            @endforelse
        </div>
    </section>
@endsection
