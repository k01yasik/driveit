@extends('layouts.admin')

@section('admin-title', 'Бортжурнал: ' . $row['name'])

@section('admin-actions')
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.journals') }}">
        <x-admin.icon name="arrow-left" :size="20"/>К списку бортжурналов
    </a>
    <a class="admin-btn admin-btn--primary" href="{{ route('admin.journals.edit', ['car' => $car->id]) }}">
        <x-admin.icon name="pencil" :size="20"/>Редактировать
    </a>
@endsection

@section('content')
    <div class="admin-grid admin-grid--split">
        <section class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">{{ $row['name'] }}</h2>
                    <p class="admin-card__sub">{{ $row['meta'] }}</p>
                </div>
                <x-admin.badge :tone="$row['tone']">{{ $row['status'] }}</x-admin.badge>
            </div>

            <div class="admin-card__body">
                <dl class="admin-kv">
                    <div class="admin-kv__row">
                        <dt>Владелец</dt>
                        <dd>
                            <div class="admin-sender">
                                <x-admin.avatar :src="$row['avatar']" :name="$row['owner']" size="sm"/>
                                <span class="admin-sender__name">{{ $row['owner'] }}</span>
                            </div>
                        </dd>
                    </div>
                    <div class="admin-kv__row">
                        <dt>Пробег</dt>
                        <dd>{{ $row['mileage'] !== '—' ? $row['mileage'] : 'не указан' }}</dd>
                    </div>
                    <div class="admin-kv__row">
                        <dt>Записей</dt>
                        <dd>{{ $row['entries'] }}</dd>
                    </div>
                    @if ($car->journal_moderated_at)
                        <div class="admin-kv__row">
                            <dt>Статус изменён</dt>
                            <dd>{{ $car->journal_moderated_at->format('d.m.Y H:i') }}</dd>
                        </div>
                    @endif
                    @if ($car->journal_reason)
                        <div class="admin-kv__row">
                            <dt>Причина</dt>
                            <dd>{{ $car->journal_reason }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="admin-card__foot">
                <div class="admin-card__actions">
                    @foreach (['hidden' => ['Скрыть', 'eye-off'], 'archived' => ['В архив', 'archive'], 'pending' => ['На проверку', 'flag'], 'active' => ['Активировать', 'check']] as $value => [$label, $icon])
                        @if ($statusKey !== $value)
                            <form method="POST" action="{{ route('admin.journals.status', ['car' => $car->id]) }}">
                                @csrf
                                <input type="hidden" name="status" value="{{ $value }}">
                                <button type="submit" class="admin-btn admin-btn--secondary">
                                    <x-admin.icon :name="$icon" :size="18"/>{{ $label }}
                                </button>
                            </form>
                        @endif
                    @endforeach
                </div>
            </div>
        </section>

        <section class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Записи бортжурнала</h2>
                    <p class="admin-card__sub">Публикации, привязанные к автомобилю</p>
                </div>
                <x-admin.badge tone="neutral">{{ $row['entries'] }}</x-admin.badge>
            </div>

            <div class="admin-card__body">
                @if ($entries->isEmpty())
                    <p class="admin-muted">Записей пока нет.</p>
                @else
                    <ul class="admin-history">
                        @foreach ($entries as $entry)
                            <li class="admin-history__item">
                                <a class="admin-cell-title admin-cell-link" href="{{ route('admin.posts.show', ['id' => $entry->id]) }}">{{ $entry->name ?: $entry->title }}</a>
                                <span class="admin-cell-meta">
                                    {{ $entry->getRawOriginal('date_published') ? \Illuminate\Support\Carbon::parse($entry->getRawOriginal('date_published'))->format('d.m.Y H:i') : '—' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                    @if ($entries->lastPage() > 1)
                        <x-admin.pagination
                            :from="$entries->firstItem() ?? 0"
                            :to="$entries->lastItem() ?? 0"
                            :total="$entries->total()"
                            :current="$entries->currentPage()"
                            :last="$entries->lastPage()"
                            :url-pattern="route('admin.journals.show', ['car' => $car->id]) . '?page={page}'"
                            :urls="[1 => route('admin.journals.show', ['car' => $car->id])]"
                        />
                    @endif
                @endif
            </div>
        </section>
    </div>
@endsection
