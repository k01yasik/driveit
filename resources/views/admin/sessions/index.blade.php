@extends('layouts.admin')

@section('admin-title', 'Активные сеансы')

@section('content')
    <section class="admin-card admin-content-card">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Пользователь</th>
                    <th>Сеанс</th>
                    <th>Последняя активность</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sessions as $session)
                    @php $owner = $users->get($session['user_id']); @endphp
                    <tr>
                        <td>
                            @if ($owner)
                                <a href="{{ route('admin.user.edit', ['username' => $owner->username]) }}">{{ $owner->username }}</a>
                            @else
                                #{{ $session['user_id'] }}
                            @endif
                        </td>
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
                @empty
                    <tr><td colspan="4" class="admin-empty-cell">Активных сеансов нет</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
