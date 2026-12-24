@extends('layouts.admin')

@section('admin-title', 'SEO-запись')

@section('admin-actions')
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.seo') }}">
        <x-admin.icon name="arrow-left" :size="20"/>К списку страниц
    </a>
    <a class="admin-btn admin-btn--secondary" href="{{ route('seo.edit', ['id' => $result['id']]) }}">
        <x-admin.icon name="pencil" :size="20"/>Редактировать
    </a>
@endsection

@section('content')
    <section class="admin-card admin-post-form">
        <div class="admin-post-form__head">
            <span class="admin-post-form__badge" aria-hidden="true">
                <x-admin.icon name="search" :size="22"/>
            </span>
            <div>
                <h2 class="admin-panel__title">{{ $result['route_name'] }}</h2>
                <p class="admin-post-form__sub">Метатеги страницы для поисковых систем</p>
            </div>
        </div>

        <div class="admin-post-form__grid">
            <dl class="admin-kv">
                <div class="admin-kv__row">
                    <dt>Имя маршрута</dt>
                    <dd><code>{{ $result['route_name'] }}</code></dd>
                </div>
                <div class="admin-kv__row">
                    <dt>Title</dt>
                    <dd>{{ $result['title'] }}</dd>
                </div>
                <div class="admin-kv__row">
                    <dt>Description</dt>
                    <dd>{{ $result['description'] }}</dd>
                </div>
                <div class="admin-kv__row">
                    <dt>Индексация</dt>
                    <dd>
                        <x-admin.badge :tone="($result['is_indexable'] ?? true) ? 'success' : 'neutral'">{{ ($result['is_indexable'] ?? true) ? 'index' : 'noindex' }}</x-admin.badge>
                        <x-admin.badge :tone="($result['is_followable'] ?? true) ? 'success' : 'neutral'">{{ ($result['is_followable'] ?? true) ? 'follow' : 'nofollow' }}</x-admin.badge>
                    </dd>
                </div>
            </dl>
        </div>

        <div class="admin-post-form__footer">
            <form method="POST" action="{{ route('seo.destroy', ['id' => $result['id']]) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="admin-btn admin-btn--secondary">
                    <x-admin.icon name="x" :size="18"/>Удалить запись
                </button>
            </form>
            <a class="admin-btn admin-btn--secondary" href="{{ route('admin.seo') }}">Назад</a>
            <a class="admin-btn admin-btn--primary" href="{{ route('seo.edit', ['id' => $result['id']]) }}">Редактировать</a>
        </div>
    </section>
@endsection
