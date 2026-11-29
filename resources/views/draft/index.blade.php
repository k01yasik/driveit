@extends('layouts.profile')

@section('content')
    <div class="row">
        <div class="col s12 l3">@include('components.profile')</div>
        <section class="col s12 l9 profile-block-content">
            <h1>{{ __('Drafts') }}</h1>
            <ul>
                @forelse ($drafts as $draft)
                    <li><a href="{{ route('draft.show', [$user['username'], $draft['id']]) }}">{{ $draft['title'] ?: $draft['slug'] }}</a></li>
                @empty
                    <li>{{ __('No results found') }}</li>
                @endforelse
            </ul>
            <form method="POST" action="{{ route('draft.store', $user['username']) }}">
                @csrf
                @if ($errors->any())
                    <ul role="alert">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
                <label for="draft-slug">{{ __('Post slug') }}</label>
                <input id="draft-slug" name="slug" required maxlength="191" value="{{ old('slug') }}">
                <label for="draft-title">{{ __('Title') }}</label>
                <input id="draft-title" name="title" maxlength="255" value="{{ old('title') }}">
                <label for="draft-body">{{ __('Body') }}</label>
                <textarea id="draft-body" name="body">{{ old('body') }}</textarea>
                <button class="btn" type="submit">{{ __('Save draft') }}</button>
            </form>
        </section>
    </div>
@endsection
