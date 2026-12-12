@extends('layouts.rd')

@section('content')
    <div class="rd-container">
        <div class="rd-layout">
            <div class="rd-main">
                <x-rd.tabs :sections="$sections ?? collect()" :active="$active ?? 'home'" />

                {{-- пунктирная дорога с ёлочками и машинкой, как в макете --}}
                <svg class="rd-road" viewBox="0 0 760 44" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0 30c60-6 110 8 170 4s110-14 180-6 130 12 200 2 150-8 210 4" fill="none"
                          stroke="currentColor" stroke-width="2.4" stroke-dasharray="12 11" />
                    <g fill="currentColor">
                        <path d="M40 40V26l9-11 9 11v14z" /><path d="M64 40V30l7-8 7 8v10z" />
                        <path d="M690 40V28l8-10 8 10v12z" />
                    </g>
                    <g fill="currentColor">
                        <path d="M368 24h22v7h-22z" /><path d="M374 19h11v5h-11z" />
                        <circle cx="374" cy="32" r="2.6" /><circle cx="385" cy="32" r="2.6" />
                    </g>
                </svg>

                <div class="rd-section-head">
                    <div>
                        <h1>Последние записи
                            <svg class="rd-section-head__decor" viewBox="0 0 40 16" aria-hidden="true">
                                <g stroke="#f26a21" stroke-width="4" stroke-linecap="round" fill="none">
                                    <path d="M3 13 11 3" /><path d="M16 13 24 3" /><path d="M29 13 37 3" />
                                </g>
                            </svg>
                        </h1>
                        <p class="rd-section-head__sub">Статьи, бортжурналы и маршруты участников DriveIt.</p>
                    </div>
                    <div class="rd-section-head__sort">
                        <span class="rd-sort">Сначала новые <x-rd.icon name="chevron-down" /></span>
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
