@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <article class="rd-static-page">
            <h1>{{ $page->title }}</h1>
            <div class="rd-post-body">
                {!! $page->body !!}
            </div>
        </article>
    </div>
@endsection
