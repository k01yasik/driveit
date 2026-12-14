@props(['notifications' => collect(), 'unread' => 0, 'readAllUrl' => null, 'indexUrl' => null])
<div class="rd-header__panel rd-notifications__panel">
    <div class="rd-header__panel-heading">
        <h2>Уведомления</h2>
        @if ($unread > 0 && $readAllUrl)
            <form class="rd-notifications__read-all" method="POST" action="{{ $readAllUrl }}">
                @csrf
                <button class="rd-header__panel-action" type="submit">Прочитать все</button>
            </form>
        @endif
    </div>
    <ul class="rd-header__list">
        @forelse ($notifications as $notification)
            @php($data = $notification->data)
            <li class="rd-notifications__item" @if ($notification->read_at === null) data-rd-unread @endif>
                @if (!empty($data['url']))
                    <a class="rd-notifications__row" href="{{ $data['url'] }}">
                        <x-rd.notification-icon :type="$data['icon'] ?? null" />
                        <span>{{ $data['title'] ?? '' }}</span>
                        <span class="rd-notifications__time">{{ $notification->created_at->diffForHumans() }}</span>
                    </a>
                @else
                    <div class="rd-notifications__row">
                        <x-rd.notification-icon :type="$data['icon'] ?? null" />
                        <span>{{ $data['title'] ?? '' }}</span>
                        <span class="rd-notifications__time">{{ $notification->created_at->diffForHumans() }}</span>
                    </div>
                @endif
            </li>
        @empty
            <li class="rd-notifications__empty">Пока нет уведомлений.</li>
        @endforelse
    </ul>
    @if ($indexUrl)
        <a class="rd-header__panel-footer" href="{{ $indexUrl }}">Все уведомления <x-rd.navigation-icon name="desktop-arrow" /></a>
    @endif
</div>
