@php($publicationDate = $post->publicationDate())
<p class="author-post-status">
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
