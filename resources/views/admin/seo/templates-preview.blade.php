@extends('layouts.admin')

@section('admin-title', 'Предпросмотр SEO-шаблонов')

@section('content')
    <section class="admin-card admin-content-card">
        <h1>Предпросмотр SEO-шаблонов</h1>
        @foreach ($samples as $type => $sample)
            <article class="admin-panel" style="margin-bottom: 16px; padding: 16px;">
                <h2>{{ $sample['label'] }}</h2>
                <p><strong>Title:</strong> {{ $sample['preview']['title'] ?? '' }}</p>
                <p><strong>Description:</strong> {{ $sample['preview']['description'] ?? '' }}</p>
            </article>
        @endforeach
        <a class="admin-btn admin-btn--secondary" href="{{ route('admin.seo.templates') }}">К шаблонам</a>
    </section>
@endsection
