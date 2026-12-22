@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <article class="rd-journal">
            <header class="rd-journal__head">
                <h1>{{ trim($car->make . ' ' . $car->model) }} {{ $car->year ? '· ' . $car->year : '' }}</h1>
                @if ($owner)
                    <p class="rd-journal__owner">Владелец: <a href="{{ route('user.profile', ['username' => $owner->username]) }}">{{ $owner->displayName() ?? $owner->username }}</a></p>
                @endif
                @if ($car->odometer_km)
                    <p>Пробег: {{ number_format((int) $car->odometer_km, 0, ',', ' ') }} км</p>
                @endif
                <dl class="rd-route-facts__list">
                    @if ($car->year)<div><dt>Год</dt><dd>{{ $car->year }}</dd></div>@endif
                    @if ($car->engine_volume)<div><dt>Двигатель</dt><dd>{{ $car->engine_volume }} л</dd></div>@endif
                    @if ($car->power_hp)<div><dt>Мощность</dt><dd>{{ $car->power_hp }} л.с.</dd></div>@endif
                    @if ($car->body)<div><dt>Кузов</dt><dd>{{ $car->body }}</dd></div>@endif
                </dl>
                <p>Записей: {{ $posts->count() }}</p>
            </header>

            @if ($album && $album->images && $album->images->count())
                <section class="rd-journal__album" aria-label="Фотоальбом">
                    <h2>Фотоальбом</h2>
                    <div class="rd-journal__gallery">
                        @foreach ($album->images as $image)
                            <img src="{{ $image->url }}" alt="{{ $image->name }}" loading="lazy">
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="rd-journal__entries" aria-label="Записи бортжурнала">
                <h2>Записи</h2>
                @forelse ($posts as $post)
                    <article class="rd-journal__entry">
                        <h3><a href="{{ route('posts.show', ['slug' => $post->slug]) }}">{{ $post->name ?: $post->title }}</a></h3>
                        @if ($post->image_path)
                            <img src="{{ asset($post->image_path) }}" alt="{{ $post->name }}" loading="lazy">
                        @endif
                        <p>{{ \Illuminate\Support\Str::limit(strip_tags((string) $post->caption), 240) }}</p>
                        <p class="rd-journal__meta">{{ $post->getRawOriginal('date_published') ? \Illuminate\Support\Carbon::parse($post->getRawOriginal('date_published'))->translatedFormat('j F Y') : '' }}</p>
                    </article>
                @empty
                    <p>Записей пока нет.</p>
                @endforelse
            </section>
        </article>
    </div>
@endsection
