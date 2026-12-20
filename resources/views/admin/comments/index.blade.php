@extends('layouts.admin')

@section('admin-title', 'Комментарии')

@section('admin-actions')
    <a class="admin-btn admin-btn--primary" href="{{ route('admin.settings.moderation') }}">
        <x-admin.icon name="settings" :size="20"/>Настройки модерации
    </a>
@endsection

@section('content')
    @include('admin.comments._content', [
        'tabs' => $tabs,
        'comments' => $comments,
        'postTypes' => $postTypes,
        'unpublished' => false,
        'paginator' => $comments,
    ])
@endsection
