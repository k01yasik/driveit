@extends('layouts.admin')

@section('admin-title', 'Медиафайлы')

@section('content')
    <section class="admin-card admin-content-card">
        <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="admin-form admin-form--inline">
            @csrf
            <div class="admin-field">
                <label class="admin-field__label" for="media-file">Загрузить изображение</label>
                <input class="admin-input" id="media-file" name="file" type="file" accept="image/jpeg,image/png,image/gif,image/webp" required>
            </div>
            <button type="submit" class="admin-btn admin-btn--primary">Загрузить</button>
        </form>

        <form method="GET" action="{{ route('admin.media') }}" class="admin-filters">
            <input class="admin-input" type="search" name="q" value="{{ $q }}" placeholder="Поиск по имени файла">
            <select class="admin-input" name="type">
                <option value="">Все типы</option>
                <option value="image" @selected($type === 'image')>Изображения</option>
                <option value="document" @selected($type === 'document')>Документы</option>
            </select>
            <button type="submit" class="admin-btn admin-btn--secondary">Фильтр</button>
        </form>

        <table class="admin-table admin-content-table">
            <thead>
                <tr>
                    <th scope="col">Файл</th>
                    <th scope="col">Путь</th>
                    <th scope="col">Размер</th>
                    <th scope="col">Тип</th>
                    <th scope="col">Действия</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($files->items as $file)
                    <tr>
                        <td>
                            @if ($file['type'] === 'image')
                                <img src="{{ $file['url'] }}" alt="" width="80" height="50" style="object-fit:cover">
                            @endif
                            {{ $file['name'] }}
                        </td>
                        <td>{{ $file['path'] }}</td>
                        <td>{{ number_format($file['size'] / 1024, 1, ',', ' ') }} КБ</td>
                        <td>{{ $file['type'] === 'image' ? 'Изображение' : 'Документ' }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.media.destroy') }}">
                                @csrf @method('DELETE')
                                <input type="hidden" name="path" value="{{ $file['path'] }}">
                                <button type="submit" class="admin-btn admin-btn--sm">Удалить</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="admin-empty-cell">Файлов нет</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
