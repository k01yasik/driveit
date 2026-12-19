@props(['url', 'title' => ''])
@php
    $vkUrl = 'https://vk.com/share.php?url=' . rawurlencode($url);
    $telegramUrl = 'https://t.me/share/url?url=' . rawurlencode($url) . '&text=' . rawurlencode($title);
@endphp
<div class="rd-share" data-share>
    <span class="rd-share__label">Поделиться</span>
    <a class="rd-share__btn" href="{{ $vkUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Поделиться ВКонтакте" title="ВКонтакте">
        <x-rd.icon name="vk" />
    </a>
    <a class="rd-share__btn" href="{{ $telegramUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Поделиться в Telegram" title="Telegram">
        <x-rd.icon name="telegram" />
    </a>
    <button type="button" class="rd-share__btn" data-share-copy data-share-url="{{ $url }}" aria-label="Скопировать ссылку" title="Скопировать ссылку">
        <x-rd.icon name="link" />
    </button>
    <span class="rd-share__status" data-share-status role="status" aria-live="polite"></span>
</div>
