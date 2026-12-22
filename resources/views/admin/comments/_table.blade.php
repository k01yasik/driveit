@php
    $formatCommentDate = static function ($raw): array {
        if (!$raw) {
            return ['—', ''];
        }
        try {
            $date = \Illuminate\Support\Carbon::parse($raw)->locale('ru');
            $day = str_replace('.', '', $date->translatedFormat('j M Y'));
            return [$day, $date->format('H:i')];
        } catch (\Throwable) {
            return ['—', ''];
        }
    };
@endphp

<div class="admin-table-wrap">
    <table class="admin-table admin-table--detailed admin-moderation-table admin-comments-table">
        <thead>
            <tr>
                <th scope="col" class="admin-table__check">
                    <input type="checkbox" class="admin-check" aria-label="Выбрать все комментарии">
                </th>
                <th scope="col">Комментарий</th>
                <th scope="col">Публикация</th>
                <th scope="col">
                    <a class="admin-table__sort" href="{{ $sortUrls['date'] }}">Дата <x-admin.icon name="arrow-down" :size="16"/></a>
                </th>
                <th scope="col">Статус</th>
                <th scope="col" class="admin-table__actions"><span class="admin-visually-hidden">Действия</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($comments as $comment)
                @php
                    $isModel = $comment instanceof \App\Comment;
                    $id = $isModel ? $comment->id : ($comment['id'] ?? null);
                    $rawMessage = $isModel ? $comment->message : ($comment['message'] ?? '');
                    $messageText = trim(html_entity_decode(strip_tags((string) $rawMessage), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                    $firstName = data_get($comment, 'user.profile.first_name');
                    $lastName = data_get($comment, 'user.profile.last_name');
                    $authorName = trim((string) $firstName . ' ' . (string) $lastName);
                    if ($authorName === '') {
                        $authorName = (string) (data_get($comment, 'user.username') ?: 'Без имени');
                    }
                    $avatar = data_get($comment, 'user.profile.avatar');
                    $avatar = is_string($avatar) && $avatar !== '' && !str_contains($avatar, 'user.svg') ? $avatar : null;

                    $post = data_get($comment, 'post');
                    $postId = (int) (data_get($post, 'id') ?? 0);
                    $postTitle = data_get($post, 'title') ?: (data_get($post, 'name') ?: 'Публикация');
                    $postSlug = data_get($post, 'slug');
                    $postUrl = $postSlug ? route('posts.show', $postSlug) : '#';
                    $postImage = data_get($post, 'image_path');
                    if (!$postImage) {
                        $postImage = asset(\App\Post::PLACEHOLDER_IMAGE);
                    }
                    $postType = $postTypes[$postId] ?? (data_get($post, 'car_id') ? 'Бортжурнал' : 'Статья');

                    $rawCreated = $isModel
                        ? $comment->getRawOriginal('created_at')
                        : ($comment['created_at_raw'] ?? ($comment['created_at'] ?? null));
                    [$dateLine, $timeLine] = $formatCommentDate($rawCreated);

                    $isVerified = (bool) ($isModel ? $comment->is_verified : ($comment['is_verified'] ?? false));
                    $statusKey = $isModel
                        ? ($comment->status ?: ($isVerified ? \App\Comment::STATUS_PUBLISHED : \App\Comment::STATUS_PENDING))
                        : ($comment['status'] ?? ($isVerified ? \App\Comment::STATUS_PUBLISHED : \App\Comment::STATUS_PENDING));
                    [$statusLabel, $statusTone] = match ($statusKey) {
                        \App\Comment::STATUS_PUBLISHED => ['Опубликовано', 'success'],
                        \App\Comment::STATUS_PENDING => ['На проверке', 'warning'],
                        \App\Comment::STATUS_HIDDEN => ['Скрыт', 'neutral'],
                        \App\Comment::STATUS_SPAM => ['Спам', 'danger'],
                        default => ['На проверке', 'warning'],
                    };
                @endphp
                <tr>
                    <td class="admin-table__check">
                        <input type="checkbox" class="admin-check" data-admin-row-check
                               form="admin-comments-bulk-form" name="ids[]" value="{{ $id }}"
                               aria-label="Выбрать комментарий {{ $authorName }}">
                    </td>
                    <td>
                        <div class="admin-cell-main">
                            <x-admin.avatar :src="$avatar" :name="$authorName" size="lg"/>
                            <div class="admin-cell-text">
                                <span class="admin-cell-title">{{ $authorName }}</span>
                                <span class="admin-comment-text">{{ $messageText }}</span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="admin-cell-main admin-publication">
                            <img class="admin-thumb admin-thumb--sm" src="{{ $postImage }}" alt="" width="104" height="65" loading="lazy">
                            <div class="admin-cell-text">
                                <a class="admin-cell-title" href="{{ $postUrl }}">{{ $postTitle }}</a>
                                <span class="admin-cell-meta">{{ $postType }}</span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="admin-meta-2 admin-table__num">
                            <span>{{ $dateLine }}</span>
                            <span class="admin-muted">{{ $timeLine }}</span>
                        </div>
                    </td>
                    <td>
                        <x-admin.badge :tone="$statusTone">{{ $statusLabel }}</x-admin.badge>
                    </td>
                    <td class="admin-table__actions">
                        <div class="admin-table__actions-inner">
                            @if ($isVerified)
                                <button type="button"
                                        class="admin-icon-btn comment-publish-button"
                                        data-id="{{ $id }}"
                                        aria-label="Скрыть комментарий">
                                    <x-admin.icon name="eye-off" :size="20" class="comment-unpublish-svg"/>
                                </button>
                            @else
                                <button type="button"
                                        class="admin-icon-btn admin-icon-btn--approve comment-publish-button"
                                        data-id="{{ $id }}"
                                        aria-label="Одобрить комментарий">
                                    <x-admin.icon name="check" :size="20" class="comment-publish-svg"/>
                                </button>
                            @endif
                            <a class="admin-icon-btn"
                               href="{{ route('admin.comment.edit', $id) }}"
                               aria-label="Редактировать комментарий">
                                <x-admin.icon name="pencil" :size="20"/>
                            </a>
                            <details class="admin-menu">
                                <summary aria-label="Действия с комментарием"><x-admin.icon name="more-horizontal" :size="20"/></summary>
                                <div class="admin-menu__panel">
                                    <a class="admin-menu__item" href="{{ $postUrl }}">Открыть публикацию</a>
                                    <a class="admin-menu__item" href="{{ route('admin.comment.edit', $id) }}">Редактировать</a>
                                    @foreach ([
                                        'published' => ['Опубликовать', 'check'],
                                        'hidden' => ['Скрыть', 'eye-off'],
                                        'spam' => ['Пометить спамом', 'flag'],
                                        'pending' => ['Вернуть на проверку', 'refresh-cw'],
                                    ] as $actionStatus => [$actionLabel, $actionIcon])
                                        @if ($statusKey !== $actionStatus)
                                            <form method="POST" action="{{ route('admin.comments.status', ['comment' => $id]) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="{{ $actionStatus }}">
                                                <button type="submit" class="admin-menu__item">
                                                    <x-admin.icon :name="$actionIcon" :size="18"/>{{ $actionLabel }}
                                                </button>
                                            </form>
                                        @endif
                                    @endforeach
                                </div>
                            </details>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="admin-empty-cell">
                        {{ $unpublished ? 'На проверке пока нет комментариев' : 'Комментариев пока нет' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
