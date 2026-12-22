@extends('layouts.admin')

@section('admin-title', 'SEO · Редиректы')

@section('content')
    <section class="admin-card admin-seo-card">
        @include('admin.seo._tabs')

        <form class="admin-filters admin-redirect-form" method="POST" action="{{ route('admin.seo.redirects.store') }}">
            @csrf
            <label class="admin-search">
                <span class="admin-sr-only">Исходный адрес</span>
                <input class="admin-input" type="text" name="from_path" value="{{ old('from_path') }}" placeholder="Старый адрес, например /old-page" aria-label="Исходный адрес" required>
            </label>
            <label class="admin-search">
                <span class="admin-sr-only">Целевой адрес</span>
                <input class="admin-input" type="text" name="to_path" value="{{ old('to_path') }}" placeholder="Новый адрес, например /posts/new-page" aria-label="Целевой адрес" required>
            </label>
            <label class="admin-select">
                <select name="status_code" aria-label="Код ответа">
                    <option value="301" @selected(old('status_code', '301') === '301')>301 — постоянный</option>
                    <option value="302" @selected(old('status_code') === '302')>302 — временный</option>
                </select>
                <x-admin.icon name="chevron-down" :size="18"/>
            </label>
            <label class="admin-check-label">
                <input type="checkbox" class="admin-check" name="is_active" value="1" checked>
                Активен
            </label>
            <button type="submit" class="admin-btn admin-btn--primary">
                <x-admin.icon name="plus" :size="18"/>Добавить редирект
            </button>
        </form>

        <div class="admin-table-wrap">
            <table class="admin-table admin-seo-table">
                <thead>
                    <tr>
                        <th scope="col">Откуда</th>
                        <th scope="col">Куда</th>
                        <th scope="col">Код</th>
                        <th scope="col">Переходов</th>
                        <th scope="col">Статус</th>
                        <th scope="col" class="admin-table__actions"><span class="admin-sr-only">Действия</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($redirects as $redirect)
                        <tr>
                            <td><code>{{ $redirect->from_path }}</code></td>
                            <td><code>{{ $redirect->to_path }}</code></td>
                            <td>{{ $redirect->status_code }}</td>
                            <td class="admin-table__num">{{ $redirect->hits }}</td>
                            <td>
                                <x-admin.badge :tone="$redirect->is_active ? 'success' : 'neutral'">{{ $redirect->is_active ? 'Активен' : 'Выключен' }}</x-admin.badge>
                            </td>
                            <td class="admin-table__actions">
                                <div class="admin-table__actions-inner">
                                    <form method="POST" action="{{ route('admin.seo.redirects.toggle', ['id' => $redirect->id]) }}">
                                        @csrf
                                        <button type="submit" class="admin-btn admin-btn--secondary admin-btn--sm">{{ $redirect->is_active ? 'Выключить' : 'Включить' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.seo.redirects.destroy', ['id' => $redirect->id]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="admin-btn admin-btn--secondary admin-btn--sm admin-btn--danger">Удалить</button>
                                    </form>
                                    <details>
                                        <summary class="admin-btn admin-btn--secondary admin-btn--sm">Редактировать</summary>
                                        <form method="POST" action="{{ route('admin.seo.redirects.update', ['id' => $redirect->id]) }}" class="admin-form" style="margin-top:8px;">
                                            @csrf @method('PUT')
                                            <input class="admin-input" name="from_path" value="{{ $redirect->from_path }}" required>
                                            <input class="admin-input" name="to_path" value="{{ $redirect->to_path }}" required>
                                            <select class="admin-input" name="status_code">
                                                <option value="301" @selected((int) $redirect->status_code === 301)>301</option>
                                                <option value="302" @selected((int) $redirect->status_code === 302)>302</option>
                                            </select>
                                            <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">Сохранить</button>
                                        </form>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="admin-empty-cell">Редиректов пока нет.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.pagination
            :from="$redirects->firstItem() ?? 0"
            :to="$redirects->lastItem() ?? 0"
            :total="$redirects->total()"
            :current="$redirects->currentPage()"
            :last="$redirects->lastPage()"
            :url-pattern="route('admin.seo.redirects') . '?page={page}'"
            :urls="[1 => route('admin.seo.redirects')]"
        />
    </section>
@endsection
