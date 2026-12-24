@extends('layouts.admin')

@section('admin-title', 'Журнал действий')

@section('content')
    <section class="admin-card admin-content-card">
        <form method="GET" action="{{ route('admin.logs') }}" class="admin-filters">
            <input class="admin-input" type="search" name="action" value="{{ $action }}" placeholder="Действие (например, user.)">
            <select class="admin-input" name="moderator">
                <option value="">Все сотрудники</option>
                @foreach ($moderators as $moderator)
                    <option value="{{ $moderator->id }}" @selected($moderatorId === (int) $moderator->id)>{{ $moderator->username }}</option>
                @endforeach
            </select>
            <button type="submit" class="admin-btn admin-btn--secondary">Фильтр</button>
        </form>

        <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Дата</th>
                    <th>Действие</th>
                    <th>Сотрудник</th>
                    <th>Объект</th>
                    <th>Детали</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ $log->created_at?->format('d.m.Y H:i') }}</td>
                        <td><code>{{ $log->action }}</code></td>
                        <td>
                            @if ($log->moderator)
                                {{ $log->moderator->username }}
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $log->subject_type ? class_basename($log->subject_type) . ' #' . $log->subject_id : '—' }}</td>
                        <td>{{ $log->details ? json_encode($log->details, JSON_UNESCAPED_UNICODE) : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="admin-empty-cell">Записей нет</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>

        {{ $logs->links() }}
    </section>
@endsection
