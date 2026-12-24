@extends('layouts.admin')

@section('admin-title', 'Профиль пользователя')

@section('admin-actions')
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.users') }}">
        <x-admin.icon name="arrow-left" :size="20"/>К списку пользователей
    </a>
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.user.edit', ['username' => $data['username']]) }}">
        <x-admin.icon name="pencil" :size="20"/>Редактировать
    </a>
    @if ($data['rip'])
        <button type="button" class="admin-btn admin-btn--secondary unban-user-button"
                data-id="{{ $data['id'] }}" data-message="Пользователь разблокирован">
            <x-admin.icon name="lock" :size="20"/>Разблокировать
        </button>
    @else
        <a class="admin-btn admin-btn--primary" href="{{ route('admin.user.delete', ['username' => $data['username']]) }}">
            <x-admin.icon name="lock" :size="20"/>Заблокировать
        </a>
    @endif
@endsection

@section('content')
    @php
        $avatar = $data['profile']['avatar'] ?? null;
        $verified = $data['email_verified_at']
            ? \Carbon\Carbon::parse($data['email_verified_at'])->format('d.m.Y H:i')
            : null;
        $registered = $data['created_at']
            ? \Carbon\Carbon::parse($data['created_at'])->format('d.m.Y')
            : null;
        $roles = $data['roles'] ?? [];
    @endphp

    <section class="admin-card admin-user-profile user-info">
        <div class="admin-user-profile__head">
            <x-admin.avatar :src="$avatar" :name="$data['username']" size="lg"/>
            <div class="admin-user-profile__names">
                <span class="admin-user-profile__username">{{ $data['username'] }}</span>
                <span class="admin-user-profile__email">{{ $data['email'] }}</span>
            </div>
            <x-admin.badge :tone="$data['rip'] ? 'danger' : 'success'">
                {{ $data['rip'] ? 'Заблокирован' : 'Активен' }}
            </x-admin.badge>
        </div>

        <div class="admin-user-profile__body">
            <dl class="admin-kv">
                <div class="admin-kv__row">
                    <dt>Почта подтверждена</dt>
                    <dd>{{ $verified ?? 'Не подтверждена' }}</dd>
                </div>
                <div class="admin-kv__row">
                    <dt>Дата регистрации</dt>
                    <dd>{{ $registered ?? '—' }}</dd>
                </div>
                @if ($roles !== [])
                    <div class="admin-kv__row">
                        <dt>Роль</dt>
                        <dd>
                            @foreach ($roles as $role)
                                <x-admin.badge tone="neutral">{{ $role['name'] }}</x-admin.badge>
                            @endforeach
                        </dd>
                    </div>
                @endif
                <div class="admin-kv__row">
                    <dt>Публичная страница</dt>
                    <dd><a class="admin-panel__link" href="{{ route('user.profile', ['username' => $data['username']]) }}">/user/{{ $data['username'] }}</a></dd>
                </div>
            </dl>
        </div>
    </section>
@endsection
