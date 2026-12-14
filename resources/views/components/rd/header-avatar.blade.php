@props(['src', 'initials'])
<span class="rd-ava rd-header__avatar" aria-hidden="true">
    @if ($src)
        <img src="{{ $src }}" alt="">
    @else
        {{ $initials }}
    @endif
</span>
