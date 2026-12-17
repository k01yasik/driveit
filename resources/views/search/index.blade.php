@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <div class="rd-search-page">
            <p class="rd-search-back">
                <a href="{{ route('page.home') }}" data-rd-back>
                    <x-rd.icon name="arrow-right" class="rd-search-back__icon" />Назад
                </a>
            </p>

            <div class="rd-section-head">
                <div>
                    <h2>Поиск</h2>
                    @if ($searches->total() > 0)
                        <p class="rd-section-head__sub">По запросу «{{ $query }}» найдено: {{ $searches->total() }}</p>
                    @else
                        <p class="rd-section-head__sub">По запросу «{{ $query }}» ничего не найдено</p>
                    @endif
                </div>
            </div>

            @if ($searches->isEmpty())
                <article class="rd-card rd-search-empty">
                    <p>Проверьте раскладку клавиатуры и попробуйте другое слово или фразу.</p>
                    <a class="rd-btn rd-btn--primary" href="{{ route('page.home') }}">На главную</a>
                </article>
            @else
                @foreach ($searches as $post)
                    @if (($post['rd_variant'] ?? 'journal') === 'article')
                        <x-rd.post-article :post="$post" :highlight="$query" />
                    @else
                        <x-rd.post-journal :post="$post" :type="$post['rd_type'] ?? null" :highlight="$query" />
                    @endif
                @endforeach

                <x-rd.pagination :paginator="$searches" :paginator-urls="true" />
            @endif
        </div>
    </div>
@endsection
