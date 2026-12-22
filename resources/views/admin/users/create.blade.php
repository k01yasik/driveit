@extends('layouts.admin')

@section('admin-title', 'Новый пользователь')

@section('content')
    <section class="admin-card admin-content-card">
        <form method="POST" action="{{ route('admin.users.store') }}" class="admin-form">
            @csrf
            <div class="admin-row-2">
                <div class="admin-field">
                    <label class="admin-field__label" for="user-username">Логин</label>
                    <input class="admin-input" id="user-username" name="username" type="text" value="{{ old('username') }}" required>
                    @error('username') <p class="admin-field__error">{{ $message }}</p> @enderror
                </div>
                <div class="admin-field">
                    <label class="admin-field__label" for="user-email">Email</label>
                    <input class="admin-input" id="user-email" name="email" type="email" value="{{ old('email') }}" required>
                    @error('email') <p class="admin-field__error">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="admin-row-2">
                <div class="admin-field">
                    <label class="admin-field__label" for="user-password">Пароль</label>
                    <input class="admin-input" id="user-password" name="password" type="password" required>
                    @error('password') <p class="admin-field__error">{{ $message }}</p> @enderror
                </div>
                <div class="admin-field">
                    <label class="admin-field__label" for="user-role">Роль</label>
                    <select class="admin-input" id="user-role" name="role">
                        @foreach ($roleOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('role', 'user') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <input type="hidden" name="email_verified" value="0">
            <label><input type="checkbox" name="email_verified" value="1" @checked(old('email_verified'))> Подтвердить почту</label>
            <div class="admin-settings-actions">
                <button type="submit" class="admin-btn admin-btn--primary">Создать пользователя</button>
                <a href="{{ route('admin.users') }}" class="admin-btn admin-btn--secondary">Отмена</a>
            </div>
        </form>
    </section>
@endsection
