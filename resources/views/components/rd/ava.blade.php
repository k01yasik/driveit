@props(['name' => '', 'avatar' => null, 'size' => null, 'initials' => null])
@php
    // у сайта есть общий файл-заглушка аватара: для него показываем инициалы
    $avatar = is_string($avatar) && !str_contains($avatar, 'user.svg') ? $avatar : null;
    $source = (string) $name;
    if (is_string($initials) && $initials !== '') {
        $letters = mb_strtoupper($initials);
    } else {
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
