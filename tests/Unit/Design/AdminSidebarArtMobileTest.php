<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\TestCase;

/**
 * Владелец смотрит админку в окне уже 1024 px (мобильная раскладка с меню-дровером):
 * там иллюстрация .admin-sidebar__art была скрыта правилом
 * `.admin-header__caption, .admin-header__divider, .admin-sidebar__art { display: none }`
 * — в дровере её не было видно, хотя в десктопной раскладке она есть.
 * Теперь иллюстрация показывается и в мобильном меню, но с ограничением высоты,
 * чтобы не съедать список разделов.
 */
class AdminSidebarArtMobileTest extends TestCase
{
    private function builtAdminCss(): string
    {
        $root = dirname(__DIR__, 3);
        $manifest = json_decode((string) file_get_contents($root . '/public/build/manifest.json'), true);
        $file = $manifest['resources/assets/sass/app.scss']['file'] ?? null;
        $this->assertIsString($file, 'в манифесте Vite нет записи resources/assets/sass/app.scss');

        return (string) file_get_contents($root . '/public/build/' . $file);
    }

    public function test_sidebar_art_is_not_hidden_in_mobile_drawer(): void
    {
        $css = $this->builtAdminCss();

        $this->assertStringNotContainsString(
            '.admin-sidebar__art{display:none}',
            $css,
            'Иллюстрация скрыта в мобильном меню (≤1023px) — в дровере её не видно'
        );
    }

    public function test_mobile_art_has_a_height_limit(): void
    {
        $css = $this->builtAdminCss();

        $pos = strpos($css, '@media (width<=1023px)');
        $this->assertNotFalse($pos, 'в CSS нет мобильного медиа-блока');

        $mobileBlock = substr($css, $pos);
        $this->assertMatchesRegularExpression(
            '/\.admin-sidebar__art img[^{]*\{[^}]*max-height:\s*(clamp\(|min\(|max\(|[\d.]+vh)/',
            $mobileBlock,
            'В мобильном меню высоту иллюстрации нужно ограничить, иначе она съест список'
        );
    }
}
