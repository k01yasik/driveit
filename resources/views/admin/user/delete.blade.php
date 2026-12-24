@extends('layouts.admin')

@section('admin-title', 'Блокировка пользователя')

@section('admin-actions')
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.users') }}">
        <x-admin.icon name="arrow-left" :size="20"/>К списку пользователей
    </a>
@endsection

@section('content')
    <section class="admin-card admin-user-profile main-content-wrapper">
        <div class="admin-user-profile__head">
            <x-admin.avatar :src="$data['profile']['avatar'] ?? null" :name="$data['username']" size="lg"/>
            <div class="admin-user-profile__names">
                <span class="admin-user-profile__username">{{ $data['username'] }}</span>
                <span class="admin-user-profile__email">{{ $data['email'] }}</span>
            </div>
        </div>

        <div class="admin-user-profile__body">
            <p class="admin-field__hint">
                Пользователь не сможет войти на сайт и оставлять записи. Разблокировать можно в любой момент в профиле.
            </p>
            <div class="admin-report-actions">
                <a class="admin-btn admin-btn--secondary" href="{{ route('admin.users') }}">Отмена</a>
                <button type="button" class="admin-btn admin-btn--primary confirm-delete-button"
                        data-id="{{ $data['id'] }}"
                        data-message="Пользователь заблокирован"
                        data-button="К списку">Заблокировать пользователя</button>
            </div>
        </div>
    </section>
@endsection
