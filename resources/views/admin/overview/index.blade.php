@extends('layouts.admin')

@section('admin-title', 'Обзор')

@section('admin-actions')
    <a class="admin-btn admin-btn--primary" href="{{ route('admin.posts.create') }}">
        <x-admin.icon name="plus" :size="20"/>
        <span>Создать пост</span>
    </a>
@endsection

@section('admin-toolbar')
    <form method="GET" action="{{ route('admin.index') }}" class="admin-period-form">
        <div class="admin-select admin-select--lead admin-period-select">
            <span class="admin-select__lead" aria-hidden="true">
                <x-admin.icon name="calendar" :size="20"/>
            </span>
            <select name="period" aria-label="Период отчёта" onchange="this.form.submit()">
                @foreach ($periods as $days => $label)
                    <option value="{{ $days }}" @selected(!($period['is_custom'] ?? false) && $period['days'] === $days)>{{ $label }}</option>
                @endforeach
            </select>
            <x-admin.icon name="chevron-down" :size="18"/>
        </div>
        <input class="admin-input" type="date" name="from" value="{{ $period['from'] ?? '' }}" aria-label="С даты">
        <input class="admin-input" type="date" name="to" value="{{ $period['to'] ?? '' }}" aria-label="По дату">
        <button type="submit" class="admin-btn admin-btn--secondary">Применить</button>
    </form>
@endsection

@section('content')
    <div class="admin-overview">
        <section class="admin-kpi-grid" aria-label="Показатели за неделю">
            @foreach ($kpi as $item)
                <article class="admin-kpi">
                    <div class="admin-kpi__main">
                        <div class="admin-kpi__label">{{ $item['label'] }}</div>
                        <div class="admin-kpi__value-row">
                            <span class="admin-kpi__value">{{ $item['value'] }}</span>
                            @php
                                $delta = (string) ($item['delta'] ?? '');
                                $deltaTone = (str_starts_with($delta, '−') || str_starts_with($delta, '-'))
                                    ? ' admin-kpi__delta--down'
                                    : (str_starts_with($delta, '+') ? '' : ' admin-kpi__delta--flat');
                            @endphp
                            <span class="admin-kpi__delta{{ $deltaTone }}">{{ $item['delta'] }}</span>
                        </div>
                    </div>
                    <span class="admin-kpi__icon admin-kpi__icon--{{ $item['tone'] }}" aria-hidden="true">
                        <x-admin.icon :name="$item['icon']" :size="24"/>
                    </span>
                </article>
            @endforeach
        </section>

        <div class="admin-grid admin-grid--wide-narrow">
            <section class="admin-panel admin-attendance" aria-labelledby="attendance-heading">
                <div class="admin-panel__head">
                    <h2 class="admin-panel__title" id="attendance-heading">Посещаемость</h2>
                    @if (! empty($attendance['current']) || ! empty($attendance['previous']))
                    <div class="admin-chart-legend">
                        <span class="admin-chart-legend__item">
                            <span class="admin-chart-legend__dot admin-chart-legend__dot--current" aria-hidden="true"></span>
                            {{ $period['days'] <= 7 ? 'Эта неделя' : 'Текущий период' }}
                        </span>
                        <span class="admin-chart-legend__item">
                            <span class="admin-chart-legend__dot" aria-hidden="true"></span>
                            {{ $period['days'] <= 7 ? 'Прошлая' : 'Предыдущий период' }}
                        </span>
                    </div>
                    @endif
                </div>
                @include('admin.overview.partials.attendance-chart', ['attendance' => $attendance])
            </section>

            <section class="admin-panel admin-moderation" aria-labelledby="moderation-heading">
                <div class="admin-panel__head">
                    <div class="admin-moderation__title">
                        <h2 class="admin-panel__title" id="moderation-heading">На модерации</h2>
                        <span class="admin-moderation__count" aria-label="Всего на модерации: {{ $moderation['total'] }}">{{ $moderation['total'] }}</span>
                    </div>
                </div>

                <ul class="admin-moderation__list">
                    <li>
                        <a class="admin-moderation__row" href="{{ route('admin.comments.unpublished') }}">
                            <span class="admin-moderation__icon admin-moderation__icon--purple" aria-hidden="true">
                                <x-admin.icon name="message-circle" :size="22"/>
                            </span>
                            <span class="admin-moderation__label">Комментарии</span>
                            <span class="admin-moderation__value">{{ $moderation['comments'] }}</span>
                            <x-admin.icon name="chevron-right" :size="18" class="admin-moderation__chevron"/>
                        </a>
                    </li>
                    <li>
                        <a class="admin-moderation__row" href="{{ route('admin.posts', ['moderation' => 'pending']) }}">
                            <span class="admin-moderation__icon admin-moderation__icon--orange" aria-hidden="true">
                                <x-admin.icon name="file-text" :size="22"/>
                            </span>
                            <span class="admin-moderation__label">Публикации</span>
                            <span class="admin-moderation__value">{{ $moderation['posts'] }}</span>
                            <x-admin.icon name="chevron-right" :size="18" class="admin-moderation__chevron"/>
                        </a>
                    </li>
                    <li>
                        <a class="admin-moderation__row" href="{{ route('admin.reports', ['status' => 'new']) }}">
                            <span class="admin-moderation__icon admin-moderation__icon--red" aria-hidden="true">
                                <x-admin.icon name="flag" :size="22"/>
                            </span>
                            <span class="admin-moderation__label">Жалобы</span>
                            <span class="admin-moderation__value">{{ $moderation['reports'] }}</span>
                            <x-admin.icon name="chevron-right" :size="18" class="admin-moderation__chevron"/>
                        </a>
                    </li>
                </ul>

                <a class="admin-btn admin-btn--tinted admin-moderation__all" href="{{ route('admin.moderation') }}">
                    Перейти к модерации
                </a>
            </section>
        </div>

        <div class="admin-grid admin-grid--wide-narrow">
            <section class="admin-panel" aria-labelledby="recent-posts-heading">
                <div class="admin-panel__head">
                    <h2 class="admin-panel__title" id="recent-posts-heading">Последние публикации</h2>
                    <a class="admin-panel__link" href="{{ route('admin.posts') }}">
                        Все публикации
                        <x-admin.icon name="chevron-right" :size="16"/>
                    </a>
                </div>

                <ul class="admin-post-list">
                    @forelse ($recentPosts as $post)
                        <li class="admin-post-row">
                            <img class="admin-post-row__thumb" src="{{ $post['image'] }}"
                                 width="127" height="53" alt="" loading="lazy">
                            <div class="admin-post-row__main">
                                <a class="admin-post-row__title" href="{{ $post['url'] }}">{{ $post['title'] }}</a>
                                <span class="admin-post-row__author">{{ $post['author'] }}</span>
                            </div>
                            <div class="admin-post-row__meta">
                                <x-admin.badge :tone="$post['tone']">{{ $post['status'] }}</x-admin.badge>
                                <time class="admin-post-row__time" datetime="{{ $post['datetime'] }}">{{ $post['time'] }}</time>
                                <details class="admin-menu">
                                    <summary aria-label="Действия с публикацией «{{ $post['title'] }}»">
                                        <x-admin.icon name="more-horizontal" :size="20"/>
                                    </summary>
                                    <div class="admin-menu__panel">
                                        <a class="admin-menu__item" href="{{ $post['url'] }}">Открыть в публикациях</a>
                                        <a class="admin-menu__item" href="{{ route('admin.posts.create', ['copy_from' => $post['id']]) }}">Создать похожий пост</a>
                                    </div>
                                </details>
                            </div>
                        </li>
                    @empty
                        <li class="admin-post-row"><span class="admin-empty-cell">Публикаций пока нет</span></li>
                    @endforelse
                </ul>
            </section>

            <section class="admin-panel" aria-labelledby="new-comments-heading">
                <div class="admin-panel__head">
                    <h2 class="admin-panel__title" id="new-comments-heading">Новые комментарии</h2>
                    <a class="admin-panel__link" href="{{ route('admin.comments') }}">
                        Все
                        <x-admin.icon name="chevron-right" :size="16"/>
                    </a>
                </div>

                <ul class="admin-comment-list">
                    @forelse ($recentComments as $comment)
                        <li class="admin-comment-row">
                            <x-admin.avatar :src="$comment['avatar']" :name="$comment['name']"
                                            size="lg" class="admin-comment-row__avatar"/>
                            <div class="admin-comment-row__main">
                                <div class="admin-comment-row__head">
                                    <a class="admin-comment-row__name" href="{{ $comment['url'] }}">{{ $comment['name'] }}</a>
                                    <time class="admin-comment-row__time" datetime="{{ $comment['datetime'] }}">{{ $comment['time'] }}</time>
                                </div>
                                <a class="admin-comment-row__text" href="{{ $comment['url'] }}">{{ $comment['text'] }}</a>
                            </div>
                        </li>
                    @empty
                        <li class="admin-comment-row"><span class="admin-empty-cell">Комментариев пока нет</span></li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endsection
