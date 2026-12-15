@extends('layouts.rd')

@section('content')
    <div class="rd-container">
        <div class="rd-layout">
            <div class="rd-main">
                {{-- пунктирная дорога с машиной и ёлочками: картинка из макета.
                     Масштабируется целиком (без preserveAspectRatio="none"), поэтому
                     машина всегда остаётся колёсами на штрихах при любой ширине --}}
                <img class="rd-road" src="/images/rd/shapes/road-cars.webp" width="1942" height="112" alt="" aria-hidden="true">

                <div class="rd-section-head">
                    <div>
                        <h2>Последние записи</h2>
                        <p class="rd-section-head__sub">Статьи, бортжурналы и маршруты участников DriveIt.</p>
                    </div>
                    <div class="rd-section-head__sort">
                        <details class="rd-sort">
                            <summary>Сначала новые <x-rd.icon name="chevron-down" /></summary>
                            <div class="rd-dropdown">
                                <a href="{{ route('page.home') }}" aria-current="page">Сначала новые</a>
                                <a href="{{ route('posts.views') }}">По просмотрам</a>
                                <a href="{{ route('posts.comments') }}">По комментариям</a>
                                <a href="{{ route('posts.rated') }}">По рейтингу</a>
                            </div>
                        </details>
                    </div>
                </div>

                @forelse ($posts as $post)
                    @if (($post['rd_variant'] ?? 'journal') === 'article')
                        <x-rd.post-article :post="$post" />
                    @else
                        <x-rd.post-journal :post="$post" :type="$post['rd_type'] ?? null" />
                    @endif
                @empty
                    <article class="rd-card">
                        <p>Пока нет опубликованных записей.</p>
                    </article>
                @endforelse

                <x-rd.pagination :paginator="$posts" />
            </div>

            <aside class="rd-side">
                @auth
                    @if (!empty($profileCard))
                        {{-- числа карточки — тестовые, как в макете (логику подсчёта не трогаем) --}}
                        <x-rd.profile-card :user="array_merge($profileCard, ['memberSince' => 2004, 'posts' => 37, 'comments' => 128, 'views' => 2400])" />
                    @endif
                    <x-rd.publications :username="auth()->user()->username" />
                    @if (!auth()->user()->hasVerifiedEmail())
                        <x-rd.verify-email />
                    @endif
                @else
                    <x-rd.login-card />
                @endauth

                <x-rd.reading-now :posts="$readingNow ?? []" />
            </aside>
        </div>
    </div>
@endsection
