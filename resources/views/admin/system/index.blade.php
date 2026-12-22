@extends('layouts.admin')

@section('admin-title', 'Состояние системы')

@section('admin-actions')
    <form method="POST" action="{{ route('admin.system.check') }}">
        @csrf
        <button type="submit" class="admin-btn admin-btn--primary">Проверить внешние сервисы</button>
    </form>
@endsection

@section('content')
    @if (session('admin_status'))
        <p class="admin-flash" role="status">{{ session('admin_status') }}</p>
    @endif

    <div class="admin-kpi-grid">
        @foreach ($snapshot['checks'] as $check)
            <section class="admin-panel">
                <h2 class="admin-panel__title">{{ $check['label'] }}</h2>
                <p>
                    <span class="admin-dot {{ $check['ok'] ? '' : 'admin-dot--off' }}" aria-hidden="true"></span>
                    {{ $check['value'] }}
                </p>
                @if (!empty($check['detail']))
                    <p class="admin-panel__text">{{ $check['detail'] }}</p>
                @endif
            </section>
        @endforeach
    </div>

    <section class="admin-panel">
        <h2 class="admin-panel__title">Окружение</h2>
        <dl class="rd-route-facts__list">
            <div><dt>PHP</dt><dd>{{ $snapshot['app']['php'] }}</dd></div>
            <div><dt>Laravel</dt><dd>{{ $snapshot['app']['laravel'] }}</dd></div>
            <div><dt>Окружение</dt><dd>{{ $snapshot['app']['environment'] }}</dd></div>
            <div><dt>Отладка</dt><dd>{{ $snapshot['app']['debug'] ? 'включена' : 'выключена' }}</dd></div>
            <div><dt>Часовой пояс</dt><dd>{{ $snapshot['app']['timezone'] }}</dd></div>
            <div><dt>URL</dt><dd>{{ $snapshot['app']['url'] }}</dd></div>
            <div><dt>Релиз</dt><dd>{{ $snapshot['app']['release'] }}</dd></div>
        </dl>
    </section>

    <section class="admin-panel">
        <h2 class="admin-panel__title">Очереди</h2>
        <dl class="rd-route-facts__list">
            <div><dt>Драйвер</dt><dd>{{ $snapshot['queue']['connection'] }}</dd></div>
            <div><dt>В очереди</dt><dd>{{ $snapshot['queue']['pending'] ?? '—' }}</dd></div>
            <div><dt>Провалено (failed_jobs)</dt><dd>{{ $snapshot['queue']['failed'] ?? '—' }}</dd></div>
        </dl>
        @if (!empty($snapshot['queue']['error']))
            <p class="admin-panel__text">Ошибка чтения очереди: {{ $snapshot['queue']['error'] }}</p>
        @endif
        @if (($snapshot['queue']['failed'] ?? 0) > 0)
            <form method="POST" action="{{ route('admin.system.clear-failed') }}" onsubmit="return confirm('Удалить все записи failed_jobs?')">
                @csrf
                <button type="submit" class="admin-btn admin-btn--secondary">Очистить failed_jobs</button>
            </form>
        @endif
    </section>

    <section class="admin-panel">
        <h2 class="admin-panel__title">Планировщик</h2>
        <p>
            <span class="admin-dot {{ $snapshot['scheduler']['overdue'] ? 'admin-dot--off' : '' }}" aria-hidden="true"></span>
            Последний запуск: {{ $snapshot['scheduler']['last_run'] ?? 'нет данных' }}
            @if ($snapshot['scheduler']['overdue']) (нет сигнала дольше 2 минут) @endif
        </p>
        <ul>
            @foreach ($snapshot['scheduler']['tasks'] as $task)
                <li><code>{{ $task }}</code></li>
            @endforeach
        </ul>
    </section>

    <section class="admin-panel">
        <h2 class="admin-panel__title">Внешние сервисы</h2>
        @if (empty($snapshot['integrations']))
            <p>Проверка ещё не запускалась. Нажмите «Проверить внешние сервисы».</p>
        @else
            <ul>
                @foreach ($snapshot['integrations'] as $key => $item)
                    <li>
                        <strong>{{ $key }}</strong>:
                        <span class="admin-dot {{ !empty($item['ok']) ? '' : 'admin-dot--off' }}" aria-hidden="true"></span>
                        {{ $item['message'] ?? '' }}
                        <small>({{ $item['checked_at'] ?? '' }})</small>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
