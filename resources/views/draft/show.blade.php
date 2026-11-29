@extends('layouts.profile')

@section('content')
    <div class="row">
        <div class="col s12 l3">@include('components.profile')</div>
        <section class="col s12 l9 profile-block-content">
            <a href="{{ route('draft.index', $user['username']) }}">{{ __('Drafts') }}</a>
            <h1>{{ $draft['title'] ?: $draft['slug'] }}</h1>
            <p>{{ $draft['description'] }}</p>
            <div>{!! nl2br(e($draft['body'] ?? '')) !!}</div>
        </section>
    </div>
@endsection
