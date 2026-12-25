<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\TestCase;

/**
 * Чекбоксы админки — в том же пастельном стиле, что и тумблер (вариант «Лаванда с обводкой»):
 * заливка #B9A7F2, обводка #9480E0, галочка тёмно-фиолетовая #4A2D9C.
 * Белая галочка на лаванде давала бы 2.13 : 1 (ниже WCAG 3 : 1), тёмная — 4.6 : 1.
 */
class AdminCheckPastelTest extends TestCase
{
    private function builtAdminCss(): string
    {
        $root = dirname(__DIR__, 3);
        $manifest = json_decode((string) file_get_contents($root . '/public/build/manifest.json'), true);
        $file = $manifest['resources/assets/sass/app.scss']['file'] ?? null;
        $this->assertIsString($file, 'в манифесте Vite нет записи resources/assets/sass/app.scss');

        return (string) file_get_contents($root . '/public/build/' . $file);
    }

    public function test_toggle_tokens_are_shared_by_switch_and_checkbox(): void
    {
        $css = $this->builtAdminCss();

        $this->assertMatchesRegularExpression('/--admin-toggle-on:\s*#b9a7f2/i', $css, 'нет токена --admin-toggle-on (#B9A7F2)');
        $this->assertMatchesRegularExpression('/--admin-toggle-on-ring:\s*#9480e0/i', $css, 'нет токена --admin-toggle-on-ring (#9480E0)');
        $this->assertMatchesRegularExpression('/--admin-toggle-ink:\s*#4a2d9c/i', $css, 'нет токена --admin-toggle-ink (#4A2D9C) для галочки');
    }

    public function test_checked_checkbox_is_pastel_with_ring(): void
    {
        $css = $this->builtAdminCss();

        $this->assertMatchesRegularExpression(
            '/\.admin-check:checked[^{]*\{[^}]*background:\s*var\(--admin-toggle-on\)/',
            $css,
            'Заливка отмеченного чекбокса должна быть var(--admin-toggle-on)'
        );
        $this->assertMatchesRegularExpression(
            '/\.admin-check:checked[^{]*\{[^}]*border-color:\s*var\(--admin-toggle-on-ring\)/',
            $css,
            'Обводка отмеченного чекбокса должна быть var(--admin-toggle-on-ring)'
        );
        $this->assertStringNotContainsString(
            'background:var(--admin-accent)',
            $this->rule($css, '.admin-check:checked'),
            'Чекбокс всё ещё красится в яркий акцент'
        );
    }

    public function test_checkbox_tick_uses_dark_ink(): void
    {
        $css = $this->builtAdminCss();

        $this->assertMatchesRegularExpression(
            '/\.admin-check:checked:after\{[^}]*border-left:[^;]*var\(--admin-toggle-ink\)/',
            $css,
            'Галочка отмеченного чекбокса должна быть var(--admin-toggle-ink)'
        );
        $this->assertMatchesRegularExpression(
            '/\.admin-check:indeterminate:after\{[^}]*background:\s*var\(--admin-toggle-ink\)/',
            $css,
            'Прочерк indeterminate должен быть var(--admin-toggle-ink)'
        );
    }

    private function rule(string $css, string $selector): string
    {
        return preg_match('/' . preg_quote($selector, '/') . '[^{]*\{([^}]*)\}/', $css, $m) ? $m[0] : '';
    }
}
