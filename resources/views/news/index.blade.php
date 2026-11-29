@extends('layouts.main')

@section('content')
    <section class="profile-block-content">
        <h1>{{ __('News') }}</h1>
        @forelse ($news as $item)
            <article>
                <h2>{{ $item->title }}</h2>
                <p>{{ $item->description }}</p>
                <div>{!! nl2br(e($item->body)) !!}</div>
            </article>
        @empty
            <p>{{ __('No news yet') }}</p>
        @endforelse
        {{ $news->links() }}
    </section>
@endsection
