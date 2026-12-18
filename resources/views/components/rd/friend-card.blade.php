@props(['user' => null, 'person' => null, 'meta' => null])
@inject('friendCards', 'App\Services\FriendCardPresenter')
@php($person = $person ?? $friendCards->person($user))
<article {{ $attributes->merge(['class' => 'rd-friend-card']) }} data-friend-row>
    <a class="rd-friend-card__person" href="{{ route('user.profile', ['username' => $person['username']]) }}">
        <x-rd.ava :name="$person['name']" :avatar="$person['avatar']" size="lg" />
        <span class="rd-friend-card__text">
            <span class="rd-friend-card__name">{{ $person['name'] }}</span>
            <span class="rd-friend-card__login">{{ '@'.$person['username'] }}</span>
            @if (!empty($person['city']))
                <span class="rd-friend-card__city"><x-rd.icon name="pin" />{{ $person['city'] }}</span>
            @endif
            @if (!empty($person['about']))
                <span class="rd-friend-card__about">{{ $person['about'] }}</span>
            @endif
        </span>
    </a>
    @if ($meta)
        <time class="rd-friend-card__date">{{ $meta }}</time>
    @endif
    @if (!$slot->isEmpty())
        <div class="rd-friend-card__actions">{{ $slot }}</div>
    @endif
</article>
