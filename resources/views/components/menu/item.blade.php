@props(['href'])

<li {{ $attributes }}><a href="{{ $href }}">{{ $slot }}</a></li>
