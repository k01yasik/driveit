@props(['name', 'mobile' => null])
<span class="rd-header-icon rd-header-icon--{{ $name }}" aria-hidden="true">
    @if ($mobile)
        <picture>
            <source media="(max-width: 980px)" srcset="{{ asset('images/rd/navigation/' . $mobile . '.svg') }}">
            <img src="{{ asset('images/rd/navigation/' . $name . '.svg') }}" alt="">
        </picture>
    @else
        <img src="{{ asset('images/rd/navigation/' . $name . '.svg') }}" alt="">
    @endif
</span>
