@php
    $kind = $kind ?? 'requests';
    $tab = $tab ?? 'incoming';
    $catalog = route('users', ['username' => auth()->user()->username]);
@endphp
<article class="rd-friends-empty" data-friend-empty-state>
    <span class="rd-friends-empty__icon"><x-rd.icon :name="$kind === 'friends' ? 'users' : 'clock'" /></span>
    @if ($kind === 'friends')
        <h2>Друзей пока нет</h2>
        <p>Загляните в <a href="{{ $catalog }}">каталог</a>, чтобы найти людей с общими интересами.</p>
    @elseif ($tab === 'outgoing')
        <h2>Исходящих заявок нет</h2>
        <p>Вы ещё не отправляли заявки в друзья. <a href="{{ $catalog }}">Найти друзей</a></p>
    @else
        <h2>Входящих заявок нет</h2>
        <p>Когда кто-то захочет добавить вас в друзья, заявка появится здесь. <a href="{{ $catalog }}">Найти друзей</a></p>
    @endif
</article>
