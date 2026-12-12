@extends('layouts.rd')

@section('content')
    <div class="rd-container">
        <div class="rd-layout">
            <div class="rd-main">
                {{-- пунктирная дорога с ёлочками и машинкой, как в макете --}}
                <svg class="rd-road" viewBox="0 0 760 44" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0 30c60-6 110 8 170 4s110-14 180-6 130 12 200 2 150-8 210 4" fill="none"
                          stroke="currentColor" stroke-width="2.4" stroke-dasharray="12 11" />
                    <g fill="currentColor">
                        <path d="m40 4-5 9h3l-7 10h5l-8 10h10v7h4v-7h10l-8-10h5l-7-10h3z" />
                        <path d="m62 14-4 7h3l-6 9h5v7h4v-7h5l-6-9h3z" />
                        <path d="m78 22-4 7h2l-5 7h5v5h3v-5h5l-5-7h2z" />
                    </g>
                    <g fill="currentColor">
                        <path d="M295 27h5l7-9h22l12 9h7l3 9h-57z" />
                        <path fill="#fbf6f4" d="m310 21-4 6h12v-6zm11 0v6h12l-7-6z" />
                        <circle cx="305" cy="36" r="5" /><circle cx="339" cy="36" r="5" />
                        <circle cx="305" cy="36" r="2" fill="#fbf6f4" /><circle cx="339" cy="36" r="2" fill="#fbf6f4" />
                    </g>
                </svg>

                <div class="rd-section-head">
                    <div>
                        <h2>Последние записи
                            <svg class="rd-section-head__decor" viewBox="0 0 40 16" aria-hidden="true">
                                <g stroke="#f26a21" stroke-width="4" stroke-linecap="round" fill="none">
                                    <path d="M3 13 11 3" /><path d="M16 13 24 3" /><path d="M29 13 37 3" />
                                </g>
                            </svg>
                        </h2>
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
                        <x-rd.profile-card :user="$profileCard" />
                    @endif
                    @if (!auth()->user()->hasVerifiedEmail())
                        <x-rd.verify-email />
                    @endif
                @else
                    <x-rd.login-card />
                @endauth

                <x-rd.sections :sidebar-sections="$sidebarSections ?? []" :sections="$sections ?? collect()" />
                <x-rd.reading-now :posts="$readingNow ?? []" />
            </aside>
        </div>
    </div>
@endsection
