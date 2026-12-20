@props(['src' => null, 'name' => '', 'size' => 'md', 'alt' => ''])

@php
    $sizeClass = match ($size) {
        'sm' => ' admin-avatar--sm',
        'lg' => ' admin-avatar--lg',
        default => '',
    };
    $parts = preg_split('/[\s._-]+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
    $initials = '';
    foreach ($parts as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        if (mb_strlen($initials) >= 2) {
            break;
        }
    }
    $initials = $initials !== '' ? $initials : 'ID';
@endphp

@if ($src)
    <img {{ $attributes->class(['admin-avatar' . $sizeClass]) }} src="{{ $src }}" alt="{{ $alt }}" loading="lazy">
@else
    <span {{ $attributes->class(['admin-avatar' . $sizeClass]) }} aria-hidden="true">{{ $initials }}</span>
@endif
