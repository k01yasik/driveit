@extends('layouts.rd')

@section('content')
    <div class="rd-container">
        <x-rd.tabs :sections="$sections ?? collect()" :active="$active ?? 'home'" />

        <div class="rd-layout">
            <div class="rd-main">
                <div class="rd-section-head">
                    <div>
                        <h1>Последние записи</h1>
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

                <x-rd.sections :sections="$sections ?? collect()" />
                <x-rd.reading-now :posts="$readingNow ?? []" />
            </aside>
        </div>
    </div>
@endsection