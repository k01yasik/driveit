@extends('layouts.admin')

@section('admin-title', 'Редактировать бортжурнал')

@section('admin-actions')
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.journals.show', ['car' => $car->id]) }}">
        <x-admin.icon name="arrow-left" :size="20"/>К бортжурналу
    </a>
@endsection

@section('content')
    <section class="admin-card">
        <div class="admin-card__head">
            <div>
                <h2 class="admin-card__title">{{ trim($car->make . ' ' . $car->model) }}</h2>
                <p class="admin-card__sub">Редактирование данных автомобиля и владельца.</p>
            </div>
        </div>
        @include('admin.journals._form', [
            'action' => route('admin.journals.update', ['car' => $car->id]),
            'method' => 'PATCH',
            'submitLabel' => 'Сохранить изменения',
        ])
    </section>
@endsection
