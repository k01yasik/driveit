<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\TestCase;

/**
 * Обводка чекбокса была 2.5 px: border 1.5px + inset-тень 1px у отмеченного.
 * Владелец попросил тоньше — 1 px, без дополнительной тени.
 */
class AdminCheckBorderWidthTest extends TestCase
{
    private function builtAdminCss(): string
    {
        $root = dirname(__DIR__, 3);
        $manifest = json_decode((string) file_get_contents($root . '/public/build/manifest.json'), true);
        $file = $manifest['resources/assets/sass/app.scss']['file'] ?? null;
        $this->assertIsString($file, 'в манифесте Vite нет записи resources/assets/sass/app.scss');

        return (string) file_get_contents($root . '/public/build/' . $file);
    }

    public function test_checkbox_border_is_one_pixel(): void
    {
        $css = $this->builtAdminCss();

        $this->assertMatchesRegularExpression(
            '/\.admin-check\{[^}]*border:1px solid var\(--admin-control-border\)/',
            $css,
            'Рамка чекбокса должна быть 1 px (сейчас 1.5 px)'
        );
        $this->assertDoesNotMatchRegularExpression(
            '/\.admin-check\{[^}]*border:1\.5px/',
            $css,
            'где-то осталась рамка 1.5 px у .admin-check'
        );
    }

    public function test_checked_checkbox_has_no_extra_inset_ring(): void
    {
        $css = $this->builtAdminCss();

        $this->assertDoesNotMatchRegularExpression(
            '/\.admin-check:(checked|indeterminate)[^{]*\{[^}]*box-shadow:\s*inset/',
            $css,
            'У отмеченного чекбокса поверх рамки дополнительная inset-тень — обводка снова толстая'
        );
        $this->assertMatchesRegularExpression(
            '/\.admin-check:checked[^{]*\{[^}]*border-color:\s*var\(--admin-toggle-on-ring\)/',
            $css,
            'Обводка отмеченного чекбокса должна остаться цвета --admin-toggle-on-ring'
        );
    }
}
