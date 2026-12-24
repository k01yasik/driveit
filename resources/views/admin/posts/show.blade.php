@extends('layouts.admin')

@section('admin-title', 'Просмотр поста')

@section('admin-actions')
    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.posts') }}">
        <x-admin.icon name="arrow-left" :size="20"/>К списку публикаций
    </a>
    <a class="admin-btn admin-btn--secondary" href="{{ route('posts.show', ['slug' => $post['slug']]) }}">
        <x-admin.icon name="external" :size="18"/>Открыть на сайте
    </a>
    <a class="admin-btn admin-btn--primary" href="{{ route('admin.posts.edit', ['id' => $post['id']]) }}">
        <x-admin.icon name="pencil" :size="20"/>Редактировать
    </a>
@endsection

@section('content')
    @php
        $archived = ! empty($post['archived_at']);
        $statusLabel = $archived ? 'В архиве' : ($post['is_published'] ? 'Опубликовано' : 'Черновик');
        $statusTone = $archived ? 'archive' : ($post['is_published'] ? 'success' : 'neutral');
        $author = $post['user']['username'] ?? null;
        $avatar = $post['user']['profile']['avatar'] ?? null;
    @endphp

    <div class="admin-grid admin-grid--split">
        <section class="admin-card admin-post-preview">
            <div class="admin-post-preview__head">
                <div class="admin-post-preview__titles">
                    <h2 class="admin-panel__title">{{ $post['name'] }}</h2>
                    <p class="admin-post-form__sub">{{ $post['title'] }}</p>
                </div>
                <x-admin.badge :tone="$statusTone">{{ $statusLabel }}</x-admin.badge>
            </div>

            @if ($post['caption'])
                <p class="admin-post-preview__lead">{{ $post['caption'] }}</p>
            @endif

            @if ($post['image_path'])
                <img class="admin-post-preview__cover" src="{{ $post['image_path'] }}" alt="{{ $post['name'] }}">
            @endif

            <div class="admin-post-preview__body">
                {!! $post['body'] !!}
            </div>
        </section>

        <section class="admin-card">
            <div class="admin-user-form__section">
                <dl class="admin-kv">
                    <div class="admin-kv__row">
                        <dt>Автор</dt>
                        <dd>
                            @if ($author)
                                <div class="admin-sender">
                                    <x-admin.avatar :src="$avatar" :name="$author" size="sm"/>
                                    <span class="admin-sender__name">{{ $author }}</span>
                                </div>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="admin-kv__row">
                        <dt>Опубликовано</dt>
                        <dd>{{ $post['date_published'] ?: '—' }}</dd>
                    </div>
                    <div class="admin-kv__row">
                        <dt>Категории</dt>
                        <dd>
                            @forelse ($post['categories'] as $category)
                                <a class="admin-chip" href="{{ route('category.show', ['category' => $category['name']]) }}">{{ $category['displayname'] }}</a>
                            @empty
                                —
                            @endforelse
                        </dd>
                    </div>
                    <div class="admin-kv__row">
                        <dt>Адрес</dt>
                        <dd><code>/posts/{{ $post['slug'] }}</code></dd>
                    </div>
                    <div class="admin-kv__row">
                        <dt>Метрики</dt>
                        <dd>
                            <span class="admin-stat-metric"><x-admin.icon name="eye" :size="18"/>{{ (int) ($post['views'] ?? 0) }}</span>
                            <span class="admin-stat-metric"><x-admin.icon name="heart" :size="18"/>{{ (int) ($post['rating_count'] ?? 0) }}</span>
                            <span class="admin-stat-metric"><x-admin.icon name="message-circle" :size="18"/>{{ (int) ($post['comments_count'] ?? 0) }}</span>
                        </dd>
                    </div>
                </dl>
            </div>
            <div class="admin-user-form__section">
                <div class="admin-report-actions">
                    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.posts.edit', ['id' => $post['id']]) }}">
                        <x-admin.icon name="pencil" :size="18"/>Редактировать пост
                    </a>
                    <a class="admin-btn admin-btn--secondary" href="{{ route('admin.posts.html', ['id' => $post['id']]) }}">
                        <x-admin.icon name="file-text" :size="18"/>Редактировать HTML
                    </a>
                </div>
            </div>
        </section>
    </div>
@endsection
