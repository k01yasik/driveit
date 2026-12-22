@extends('layouts.rd')

@section('content')
    @php
        $member = $profile['user'];
        $username = $member['username'];
        $isOwner = $profile['isOwner'];
        $stats = $profile['stats'];
        $owner = $profile['owner'];
        $completeness = $profile['completeness'];
        $cover = $member['cover'] ?: asset('images/rd/profile/profile-cover-sunset.webp');
        $sorts = [
            'newest' => 'Сначала новые',
            'views' => 'По просмотрам',
            'likes' => 'По лайкам',
            'comments' => 'По комментариям',
        ];
        $aboutRows = array_values(array_filter([
            $member['interests'] ? ['icon' => 'heart', 'label' => 'Интересы', 'value' => $member['interests']] : null,
            $member['city'] ? ['icon' => 'pin', 'label' => 'Город', 'value' => $member['city']] : null,
            $member['member_since'] ? ['icon' => 'calendar', 'label' => 'В сообществе с', 'value' => $member['member_since']] : null,
            $member['favorite_car'] ? ['icon' => 'car', 'label' => 'Любимый автомобиль', 'value' => $member['favorite_car']] : null,
        ]));
    @endphp

    <section class="rd-profile-hero">
        <img class="rd-profile-hero__photo" src="{{ $cover }}" alt="" aria-hidden="true">

        <div class="rd-container rd-profile-hero__inner">
            <div class="rd-profile-hero__id">
                <div class="rd-profile-hero__avatar">
                    <x-rd.ava :name="$member['name']" :initials="$member['initials']" :avatar="$member['avatar']" size="profile" />
                    @if ($isOwner)
                        <form class="rd-profile-hero__camera" method="POST" action="{{ route('user.avatar.upload') }}" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="profile_form" value="1">
                            <label title="Обновить аватар">
                                <x-rd.icon name="camera" />
                                <span class="rd-sr">Обновить аватар</span>
                                <input class="rd-sr" type="file" name="avatar_upload" accept="image/jpeg,image/png,image/webp" onchange="this.form.submit()" required>
                            </label>
                        </form>
                    @endif
                </div>

                <div class="rd-profile-hero__text">
                    <h1>{{ $member['name'] }}</h1>
                    <p class="rd-profile-hero__role"><x-rd.icon name="users" /> Участник сообщества DriveIt</p>
                    @if (!empty($member['about']))
                        <p class="rd-profile-hero__bio">{{ \Illuminate\Support\Str::limit($member['about'], 300) }}</p>
                    @endif

                    <div class="rd-profile-hero__actions">
                        @if ($isOwner)
                            <a class="rd-btn rd-btn--primary" href="{{ route('user.settings', $username) }}">
                                <x-rd.icon name="pencil" /> Редактировать профиль
                            </a>
                            <form method="POST" action="{{ route('user.cover.upload', $username) }}" enctype="multipart/form-data">
                                @csrf
                                <label class="rd-btn rd-btn--outline rd-profile-hero__cover">
                                    <x-rd.icon name="image" /> Сменить обложку
                                    <input class="rd-sr" type="file" name="cover_upload" accept="image/jpeg,image/png,image/webp" onchange="this.form.submit()" required>
                                </label>
                            </form>
                        @else
                            <x-rd.friend-action :profile="$profile" :username="$username" />
                            @auth
                                <x-report-form type="user" :id="$member['id']"/>
                            @endauth
                        @endif
                    </div>

                    @if (session('report_status'))
                        <p class="rd-post-flash" role="status">{{ session('report_status') }}</p>
                    @endif

                    @if ($errors->any())
                        <ul class="rd-profile-hero__errors" role="alert">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <dl class="rd-profile-stats">
                <div class="rd-profile-stats__item">
                    <dt>{{ $stats['posts']['display'] }}</dt>
                    <dd>{{ $stats['posts']['label'] }}</dd>
                </div>
                <div class="rd-profile-stats__item">
                    <a href="{{ route('user.friends', ['username' => $username]) }}">
                        <dt>{{ $stats['friends']['display'] }}</dt>
                        <dd>{{ $stats['friends']['label'] }}</dd>
                    </a>
                </div>
                <div class="rd-profile-stats__item">
                    <dt>{{ $stats['views']['display'] }}</dt>
                    <dd>{{ $stats['views']['label'] }}</dd>
                </div>
            </dl>
        </div>
    </section>

    <div class="rd-container">
        <div class="rd-layout rd-profile-layout">
            <div class="rd-main">
                @if ($isOwner)
                    <section class="rd-panel rd-profile-owner">
                        <h2 class="rd-profile-block-title"><x-rd.icon name="pencil" /> Мои публикации</h2>
                        <div class="rd-profile-owner__actions">
                            <a class="rd-btn rd-btn--primary" href="{{ route('user.posts.create', ['username' => $username]) }}">
                                <x-rd.icon name="plus" /> Новый пост
                            </a>
                            @if ($owner['draft'])
                                <a class="rd-btn rd-btn--outline" href="{{ route('draft.show', ['username' => $username, 'draft' => $owner['draft']['id']]) }}">
                                    <x-rd.icon name="doc" /> Продолжить черновик
                                </a>
                            @endif
                            <a class="rd-link rd-profile-owner__all" href="{{ route('user.posts.index', ['username' => $username]) }}">
                                Мои посты <x-rd.icon name="arrow-right" />
                            </a>
                        </div>
                        @if ($owner['scheduled_at'])
                            <p class="rd-profile-owner__scheduled">
                                <x-rd.icon name="calendar" /> Запланировано на {{ $owner['scheduled_at'] }}
                            </p>
                        @endif
                        <img class="rd-profile-owner__decor" src="/images/rd/profile/panel-trees.webp" alt="" aria-hidden="true">
                    </section>
                @endif

                <div class="rd-section-head rd-profile-feed-head">
                    <div>
                        <h2>Публикации</h2>
                        <p class="rd-section-head__sub">Бортжурналы, маршруты, статьи и другие материалы</p>
                    </div>
                    <div class="rd-section-head__sort">
                        <details class="rd-sort">
                            <summary>{{ $sorts[$sort] }} <x-rd.icon name="chevron-down" /></summary>
                            <div class="rd-dropdown">
                                @foreach ($sorts as $key => $label)
                                    <a href="{{ route('user.profile', array_filter(['username' => $username, 'sort' => $key === 'newest' ? null : $key])) }}"
                                       @if ($sort === $key) aria-current="page" @endif>{{ $label }}</a>
                                @endforeach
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

                <x-rd.pagination :paginator="$posts" :paginator-urls="true" />

                @if ($isOwner && $completeness)
                    <section class="rd-panel rd-profile-completeness">
                        <h2 class="rd-profile-block-title"><x-rd.icon name="users" /> Заполненность профиля</h2>
                        <img class="rd-profile-completeness__decor" src="/images/rd/profile/completeness-trees.webp" alt="" aria-hidden="true">
                        <img class="rd-profile-completeness__envelope" src="/images/rd/profile/completeness-envelope.webp" alt="" aria-hidden="true">
                        <div class="rd-profile-completeness__grid">
                            <div class="rd-profile-ring" style="--rd-progress: {{ $completeness['percent'] }}">
                                <span>{{ $completeness['percent'] }}%</span>
                            </div>
                            <div class="rd-profile-completeness__status">
                                <strong>{{ $completeness['title'] }}</strong>
                                <span>{{ $completeness['note'] }}</span>
                            </div>
                            <ul class="rd-profile-completeness__list">
                                @foreach ($completeness['items'] as $item)
                                    <li class="{{ $item['done'] ? 'is-done' : '' }}">
                                        <span class="rd-profile-completeness__mark">
                                            @if ($item['done'])
                                                <x-rd.icon name="check" />
                                            @endif
                                        </span>
                                        {{ $item['label'] }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </section>
                @endif

                <section class="rd-panel rd-profile-about">
                    <h2 class="rd-profile-block-title"><x-rd.icon name="users" /> О пользователе</h2>
                    <img class="rd-profile-about__decor" src="/images/rd/profile/about-scene.webp" alt="" aria-hidden="true">
                    <dl class="rd-profile-about__list">
                        @foreach ($aboutRows as $row)
                            <div class="rd-profile-about__row">
                                <dt><x-rd.icon :name="$row['icon']" /> {{ $row['label'] }}</dt>
                                <dd>{{ $row['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            </div>

            <aside class="rd-side rd-profile-side">
                @if ($isOwner)
                    <section class="rd-panel rd-profile-sections">
                        <h2 class="rd-side-title"><x-rd.icon name="menu" /> Разделы профиля</h2>
                        <ul class="rd-profile-sections__list">
                            <li>
                                <a href="{{ route('user.friends', ['username' => $username]) }}">
                                    <x-rd.icon name="users" /> Друзья
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('user.requests', ['username' => $username]) }}">
                                    <x-rd.icon name="mail" /> Заявки
                                    @if (($friendRequestCount ?? 0) > 0)<span class="rd-count">{{ $friendRequestCount }}</span>@endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('user.messages', ['username' => $username]) }}">
                                    <x-rd.icon name="chat" /> Сообщения
                                    @if (($unreadMessageCount ?? 0) > 0)<span class="rd-count">{{ $unreadMessageCount }}</span>@endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('user.notifications', ['username' => $username]) }}">
                                    <x-rd.icon name="bell" /> Уведомления
                                    @if (($unreadNotificationCount ?? 0) > 0)<span class="rd-count">{{ $unreadNotificationCount }}</span>@endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('draft.index', ['username' => $username]) }}">
                                    <x-rd.icon name="pencil" /> Черновики
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('user.albums.index', ['username' => $username]) }}">
                                    <x-rd.icon name="image" /> Альбомы
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('user.maintenance.index', ['username' => $username]) }}">
                                    <x-rd.icon name="wrench" /> Обслуживание
                                    @if (($dueMaintenanceCount ?? 0) > 0)<span class="rd-count">{{ $dueMaintenanceCount }}</span>@endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('user.settings', ['username' => $username]) }}">
                                    <x-rd.icon name="gear" /> Настройки
                                </a>
                            </li>
                        </ul>
                    </section>
                @endif

                @if ($profile['cars'])
                    <section class="rd-panel rd-profile-cars">
                        <h2 class="rd-side-title"><x-rd.icon name="car" /> Автомобили</h2>
                        <img class="rd-profile-block__decor" src="/images/rd/profile/cars-trees.webp" alt="" aria-hidden="true">
                        @foreach ($profile['cars'] as $car)
                            <article class="rd-profile-car">
                                @if ($car['image'])
                                    <img class="rd-profile-car__photo" src="{{ $car['image'] }}" alt="{{ $car['name'] }}" loading="lazy">
                                @endif
                                <div class="rd-profile-car__row">
                                    <div>
                                        <h3>{{ $car['name'] }}</h3>
                                        @if ($car['specs'])
                                            <p>{{ $car['specs'] }}</p>
                                        @endif
                                    </div>
                                    @if ($car['is_primary'])
                                        <span class="rd-badge rd-badge--lavender">Основной</span>
                                    @endif
                                </div>
                                @if ($car['album'])
                                    <a class="rd-link" href="{{ $car['album']['url'] }}">
                                        Фотоальбом {{ $car['name'] }} <x-rd.icon name="arrow-right" />
                                    </a>
                                @endif
                            </article>
                        @endforeach
                    </section>
                @endif

                @if ($profile['maintenance'])
                    <section class="rd-panel rd-profile-maintenance">
                        <h2 class="rd-side-title"><x-rd.icon name="wrench" /> Ближайшее ТО</h2>
                        <img class="rd-profile-block__decor rd-profile-block__decor--small" src="/images/rd/profile/maintenance-can.webp" alt="" aria-hidden="true">
                        <div class="rd-profile-reminder">
                            <x-rd.icon name="calendar" />
                            <div>
                                <strong>{{ $profile['maintenance']['car'] }} <span>• {{ $profile['maintenance']['title'] }}</span></strong>
                                @if ($profile['maintenance']['due'])
                                    <p>{{ $profile['maintenance']['due'] }}</p>
                                @endif
                            </div>
                        </div>
                        <a class="rd-link" href="{{ route('user.maintenance.index', ['username' => $username]) }}">
                            Все напоминания <x-rd.icon name="arrow-right" />
                        </a>
                    </section>
                @endif

                @if ($profile['albums'])
                    <section class="rd-panel rd-profile-albums">
                        <h2 class="rd-side-title"><x-rd.icon name="image" /> Фотоальбомы</h2>
                        <div class="rd-profile-albums__grid">
                            @foreach ($profile['albums'] as $album)
                                <a class="rd-profile-album" href="{{ $album['url'] }}">
                                    <img src="{{ $album['cover'] }}" alt="" loading="lazy">
                                    <span>{{ $album['name'] }}</span>
                                </a>
                            @endforeach
                        </div>
                        <a class="rd-link" href="{{ route('user.albums.index', ['username' => $username]) }}">
                            Все альбомы <x-rd.icon name="arrow-right" />
                        </a>
                    </section>
                @endif

                @if ($profile['achievements'])
                    <section class="rd-panel rd-profile-achievements">
                        <h2 class="rd-side-title"><x-rd.icon name="star" /> Достижения</h2>
                        <img class="rd-profile-block__decor" src="/images/rd/profile/achievements-trees.webp" alt="" aria-hidden="true">
                        <ul class="rd-profile-achievements__list">
                            @foreach ($profile['achievements'] as $achievement)
                                <li>
                                    <img src="{{ $achievement['image'] }}" alt="" width="55" height="51" loading="lazy">
                                    <strong>{{ $achievement['title'] }}</strong>
                                    <span>{{ $achievement['note'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($profile['contacts'])
                    <section class="rd-panel rd-profile-contacts">
                        <h2 class="rd-side-title"><x-rd.icon name="info" /> Контакты</h2>
                        <ul class="rd-profile-contacts__list">
                            @foreach ($profile['contacts'] as $contact)
                                <li>
                                    <span class="rd-profile-contacts__icon"><x-rd.icon :name="$contact['icon']" /></span>
                                    <a href="{{ $contact['url'] }}" target="_blank" rel="nofollow noopener noreferrer">{{ $contact['text'] }}</a>
                                    <x-rd.icon name="arrow-right" />
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($profile['routes'])
                    <section class="rd-panel rd-profile-routes">
                        <h2 class="rd-side-title"><x-rd.icon name="pin" /> Маршруты автора</h2>
                        <img class="rd-profile-block__decor" src="/images/rd/profile/routes-trees.webp" alt="" aria-hidden="true">
                        @foreach ($profile['routes'] as $item)
                            <a class="rd-profile-route" href="{{ $item['url'] }}">
                                <img src="{{ $item['image'] }}" alt="" loading="lazy">
                                <span>
                                    <strong>{{ $item['title'] }}</strong>
                                    @if ($item['date'])
                                        <small>{{ $item['date'] }}</small>
                                    @endif
                                </span>
                            </a>
                        @endforeach
                        <a class="rd-link" href="{{ route('category.show', ['category' => 'routes']) }}">
                            Все маршруты автора <x-rd.icon name="arrow-right" />
                        </a>
                    </section>
                @endif
            </aside>
        </div>
    </div>
@endsection
