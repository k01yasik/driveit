@php
    $profile = $comment['user']['profile'] ?? [];
    $authorName = trim(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? '')) ?: $comment['user']['username'];
    $isOwn = auth()->check() && (int) auth()->id() === (int) $comment['user_id'];
    $isVerified = (int) $comment['is_verified'] === 1;
@endphp
<article id="comment-{{ $comment['id'] }}" class="comment-item rd-comment level-{{ $comment['level'] }}" data-level="{{ $comment['level'] }}" style="--comment-level: {{ min((int) $comment['level'], 5) }}">
    <header class="rd-comment__head">
        <a class="rd-comment__author" href="{{ route('user.profile', ['username' => $comment['user']['username']]) }}">
            <x-rd.ava :name="$authorName" :avatar="$profile['avatar'] ?? null" />
            <span class="rd-comment__author-text">
                <strong>{{ $authorName }}</strong>
                <span>{{ '@' . $comment['user']['username'] }}</span>
            </span>
        </a>
        <time class="rd-comment__time">{{ $comment['created_at'] }}</time>
    </header>
    <div class="rd-comment__body">
        @if ($isVerified)
            {!! $comment['message'] !!}
        @else
            <p>Комментарий отправлен на модерацию.</p>
        @endif
    </div>
    @if ($isOwn || ($comment['level'] < 3 && $isVerified && $authenticated) || (! $isOwn && $authenticated && $isVerified))
        <footer class="rd-comment__actions">
            @if ($isOwn)
                <a class="rd-comment__action" href="{{ route('user.comment.edit', [$comment['user']['username'], $comment['id']]) }}">Редактировать</a>
            @endif
            @if ($comment['level'] < 3 && $isVerified && $authenticated)
                <button type="button" class="rd-comment__action reply-button" data-level="{{ $comment['level'] }}" data-parent="{{ $comment['id'] }}">Ответить</button>
            @endif
            @if (! $isOwn && $authenticated && $isVerified)
                <x-report-form type="comment" :id="$comment['id']"/>
            @endif
        </footer>
    @endif
</article>
@foreach ($comment['children'] ?? [] as $reply)
    @include('components.comment', ['comment' => $reply])
@endforeach
