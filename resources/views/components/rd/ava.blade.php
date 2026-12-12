@props(['name' => '', 'avatar' => null, 'size' => null])
@php
    $source = (string) $name;
    $parts = preg_split('/[\s._-]+/u', trim($source)) ?: [];
    $letters = '';
    foreach ($parts as $part) {
        if ($part !== '') {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        if (mb_strlen($letters) === 2) {
            break;
        }
    }
    if ($letters === '') {
        $letters = mb_strtoupper(mb_substr($source, 0, 2));
    }
    $classes = 'rd-ava' . ($size ? ' rd-ava--' . $size : '');
@endphp
<span {{ $attributes->merge(['class' => $classes]) }}>
    @if (!empty($avatar))
        <img src="{{ $avatar }}" alt="{{ $source }}">
    @else
        {{ $letters }}
    @endif
</span>
