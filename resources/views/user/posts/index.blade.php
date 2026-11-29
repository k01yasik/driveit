@extends('layouts.profile')

@section('main-class', 'author-post-main')

@section('content')
    <section class="author-posts">
        <header class="author-posts-heading">
            <h1>Мои посты</h1>
            <a class="author-post-button" href="{{ route('user.posts.create', auth()->user()->username) }}">Новый пост</a>
        </header>

        @forelse ($posts as $post)
            <article class="author-post-panel author-post-row">
                <div>
                    <h2>{{ $post->name }}</h2>
                    @include('user.posts.status', ['post' => $post])
                </div>
                <div class="author-post-actions">
                    @if ($post->isPublished())
                        <a class="author-post-button author-post-secondary" href="{{ route('posts.show', $post->slug) }}">Открыть</a>
                    @endif
                    <a class="author-post-button author-post-secondary" href="{{ route('user.posts.edit', [auth()->user()->username, $post]) }}">Редактировать</a>
                </div>
            </article>
        @empty
            <p class="author-post-panel">У вас пока нет постов.</p>
        @endforelse

        {{ $posts->links() }}
    </section>
@endsection
