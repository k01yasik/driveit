@extends('layouts.admin')

@section('admin-title', 'Жалоба №' . $report->id)

@section('admin-actions')
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.reports') }}">
        <x-admin.icon name="arrow-left" :size="20"/>К списку жалоб
    </a>
@endsection

@section('content')
    @php
        $isOpen = in_array($report->status, [\App\Report::STATUS_NEW, \App\Report::STATUS_REVIEWING], true);
        $moderatorNames = collect($moderators)->keyBy('id');
    @endphp

    <div class="admin-grid admin-grid--split">
        <section class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Обращение №{{ $report->id }}</h2>
                    <p class="admin-card__sub">Поступило {{ $row['date'] }} в {{ $row['time'] }}</p>
                </div>
                <x-admin.badge :tone="$row['tone']">{{ $row['status'] }}</x-admin.badge>
            </div>

            <div class="admin-card__body">
            <dl class="admin-kv">
                <div class="admin-kv__row">
                    <dt>Причина</dt>
                    <dd>{{ $row['reason'] }}</dd>
                </div>
                <div class="admin-kv__row">
                    <dt>Подробности</dt>
                    <dd>{{ $row['details'] }}</dd>
                </div>
                <div class="admin-kv__row">
                    <dt>Отправитель</dt>
                    <dd>
                        <div class="admin-sender">
                            <x-admin.avatar :src="$row['avatar']" :name="$row['sender']" size="sm"/>
                            <span class="admin-sender__name">{{ $row['sender'] }}</span>
                        </div>
                    </dd>
                </div>
                <div class="admin-kv__row">
                    <dt>Ответственный</dt>
                    <dd>{{ $row['moderator'] ?? 'Не назначен' }}</dd>
                </div>
                @if ($report->reviewed_at)
                    <div class="admin-kv__row">
                        <dt>Рассмотрена</dt>
                        <dd>{{ $report->reviewed_at->format('d.m.Y H:i') }}</dd>
                    </div>
                @endif
                @if ($report->resolution)
                    <div class="admin-kv__row">
                        <dt>Резолюция</dt>
                        <dd>{{ $report->resolution }}</dd>
                    </div>
                @endif
            </dl>
            </div>

            @if ($isOpen)
                <div class="admin-card__foot">
                <div class="admin-report-actions" id="decision">
                    @if ($report->status === \App\Report::STATUS_NEW)
                        <form method="POST" action="{{ route('admin.reports.take', ['report' => $report->id]) }}">
                            @csrf
                            <button type="submit" class="admin-btn admin-btn--primary">
                                <x-admin.icon name="clipboard-check" :size="18"/>Взять на проверку
                            </button>
                        </form>
                    @endif

                    <form class="admin-report-form" method="POST" action="{{ route('admin.reports.assign', ['report' => $report->id]) }}">
                        @csrf
                        <label class="admin-field" for="report-moderator">Ответственный модератор</label>
                        <select class="admin-input" id="report-moderator" name="moderator_id" required>
                            @foreach ($moderators as $moderator)
                                <option value="{{ $moderator['id'] }}" @selected((int) $report->moderator_id === $moderator['id'])>{{ $moderator['name'] }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="admin-btn admin-btn--secondary">Назначить</button>
                    </form>

                    <form class="admin-report-form" method="POST" action="{{ route('admin.reports.confirm', ['report' => $report->id]) }}">
                        @csrf
                        <label class="admin-field" for="report-confirm-resolution">Подтвердить жалобу</label>
                        <textarea class="admin-input" id="report-confirm-resolution" name="resolution" rows="2" maxlength="2000" placeholder="Комментарий для заявителя и нарушителя"></textarea>
                        <label class="admin-checkbox">
                            <input class="admin-check" type="checkbox" name="hide_content" value="1">
                            <span>Скрыть контент{{ $target instanceof \App\Comment ? ' (комментарий)' : ($target instanceof \App\Post ? ' (снять публикацию)' : ' (заблокировать пользователя)') }}</span>
                        </label>
                        @if (! ($target instanceof \App\User))
                            <label class="admin-checkbox">
                                <input class="admin-check" type="checkbox" name="ban_author" value="1">
                                <span>Заблокировать автора</span>
                            </label>
                        @endif
                        <button type="submit" class="admin-btn admin-btn--primary">Подтвердить жалобу</button>
                    </form>

                    <form class="admin-report-form" method="POST" action="{{ route('admin.reports.reject', ['report' => $report->id]) }}">
                        @csrf
                        <label class="admin-field" for="report-reject-resolution">Отклонить жалобу</label>
                        <textarea class="admin-input" id="report-reject-resolution" name="resolution" rows="2" maxlength="2000" placeholder="Почему нарушение не подтвердилось"></textarea>
                        <button type="submit" class="admin-btn admin-btn--secondary admin-btn--danger">Отклонить жалобу</button>
                    </form>
                </div>
                </div>
            @endif
        </section>

        <section class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Объект жалобы</h2>
                    <p class="admin-card__sub">{{ $row['type'] }}</p>
                </div>
                @if ($row['object_url'])
                    <a class="admin-btn admin-btn--secondary" href="{{ $row['object_url'] }}">Перейти к объекту</a>
                @endif
            </div>

            <div class="admin-card__body">
            <div class="admin-report-object admin-report-object--detail">
                <img class="admin-thumb admin-thumb--sm" src="{{ $row['image'] }}" alt="" width="104" height="65" loading="lazy">
                <div class="admin-cell-text">
                    <span class="admin-cell-title">{{ $row['object'] }}</span>
                    <span class="admin-cell-meta">{{ $row['type'] }} · ID {{ $report->reportable_id }}</span>
                </div>
            </div>

            <h3 class="admin-card__title admin-card__title--sm">История модерации</h3>
            @if ($history->isEmpty())
                <p class="admin-muted">Действий пока не было.</p>
            @else
                <ul class="admin-history">
                    @foreach ($history as $entry)
                        @php
                            $entryModerator = $entry->moderator;
                            $entryName = $entryModerator
                                ? (trim(((string) ($entryModerator->profile?->first_name ?? '')) . ' ' . ((string) ($entryModerator->profile?->last_name ?? ''))) ?: $entryModerator->username)
                                : 'Система';
                        @endphp
                        <li class="admin-history__item">
                            <span class="admin-history__action">{{ $entry->action }}</span>
                            <span class="admin-cell-meta">{{ $entryName }} · {{ $entry->created_at?->format('d.m.Y H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            </div>
        </section>
    </div>
@endsection
