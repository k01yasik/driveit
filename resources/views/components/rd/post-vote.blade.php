@props(['post' => []])
@php
    $viewer = Auth::id();
    $canVote = $viewer !== null
        && !empty($post['is_published'])
        && empty($post['archived_at'])
        && ($post['publication_due'] ?? true);
    $voted = $post['viewer_voted'] ?? false;
    $count = (int) ($post['rating_count'] ?? 0);
@endphp
@if ($canVote)
    <button type="button" class="rd-post-vote {{ $voted ? 'is-voted' : '' }}"
        data-id="{{ $post['id'] }}" data-rating-url="{{ route('rating.post') }}"
        aria-pressed="{{ $voted ? 'true' : 'false' }}" aria-label="{{ __('Vote for post') }}">
        <x-rd.icon name="heart" />
        <span data-rating-count data-stat="likes">{{ $count }}</span>
        <span data-rating-status @if (!$voted) hidden @endif>{{ __('You voted') }}</span>
    </button>
@elseif ($viewer !== null)
    <span class="rd-post-vote rd-post-vote--static">
        <x-rd.icon name="heart" />
        <span data-rating-count data-stat="likes">{{ $count }}</span>
    </span>
@else
    <a class="rd-post-vote rd-post-vote--guest" href="{{ route('login') }}" aria-label="Нравится — войдите, чтобы оценить">
        <x-rd.icon name="heart" />
        <span data-rating-count data-stat="likes">{{ $count }}</span>
        <span class="rd-post-vote__hint">Войдите, чтобы оценить</span>
    </a>
@endif
