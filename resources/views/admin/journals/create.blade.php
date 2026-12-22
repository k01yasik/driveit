@extends('layouts.admin')

@section('admin-title', 'Создать бортжурнал')

@section('admin-actions')
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.journals') }}">
        <x-admin.icon name="arrow-left" :size="20"/>К списку
    </a>
@endsection

@section('content')
    <section class="admin-card">
        <div class="admin-card__head">
            <div>
                <h2 class="admin-card__title">Создать бортжурнал</h2>
                <p class="admin-card__sub">Новый автомобиль владельца. Записи бортжурнала привязываются к нему при редактировании публикации.</p>
            </div>
        </div>
        @include('admin.journals._form', [
            'action' => route('admin.journals.store'),
            'method' => 'POST',
            'submitLabel' => 'Создать бортжурнал',
        ])
    </section>
@endsection
