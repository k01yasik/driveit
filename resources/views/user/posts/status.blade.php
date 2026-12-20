@php($publicationDate = $post->publicationDate())
@php($state = $post->archived_at !== null ? 'archived' : ($post->isPublished() ? 'published' : ($post->is_published && $publicationDate ? 'scheduled' : 'draft')))
<p class="rd-author-status rd-author-status--{{ $state }}" data-post-status="{{ $state }}">
    @if ($post->archived_at !== null)
        В архиве
    @elseif ($post->isPublished())
        Опубликован
    @elseif ($post->is_published && $publicationDate)
        Запланирован на <time datetime="{{ $publicationDate->toIso8601String() }}">{{ $publicationDate->format('d.m.Y H:i') }}</time>
        ({{ config('app.timezone') }})
    @else
        Не опубликован
    @endif
</p>
