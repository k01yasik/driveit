<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\TestCase;

/**
 * Последние три жёстко заданных фиолетовых из старой палитры переведены в пастельную семью:
 * аватар в шапке (#6D2BE0, белые инициалы), счётчик в меню (#5A2EC2) и текст чипов/панели
 * массовых действий (#4A16B0). Инициалы на лаванде — тёмные (--admin-accent-ink, 4.6 : 1),
 * белые дали бы 2.13 : 1.
 */
class AdminPastelLeftoversTest extends TestCase
{
    private function builtAdminCss(): string
    {
        $root = dirname(__DIR__, 3);
        $manifest = json_decode((string) file_get_contents($root . '/public/build/manifest.json'), true);
        $file = $manifest['resources/assets/sass/app.scss']['file'] ?? null;
        $this->assertIsString($file, 'в манифесте Vite нет записи resources/assets/sass/app.scss');

        return (string) file_get_contents($root . '/public/build/' . $file);
    }

    public function test_no_bright_purple_leftovers_in_admin_css(): void
    {
        $css = strtolower($this->builtAdminCss());

        foreach (['#6d2be0', '#5a2ec2', '#4a16b0'] as $hex) {
            $this->assertStringNotContainsString($hex, $css, 'в админке остался яркий фиолетовый ' . strtoupper($hex));
        }
    }

    public function test_header_avatar_is_pastel_with_ink_initials(): void
    {
        $css = $this->builtAdminCss();

        $this->assertMatchesRegularExpression(
            '/\.admin-header__avatar\{[^}]*background:\s*var\(--admin-toggle-on\)/',
            $css,
            'фон аватара в шапке должен быть пастельным (--admin-toggle-on)'
        );
        $this->assertMatchesRegularExpression(
            '/\.admin-header__avatar\{[^}]*color:\s*var\(--admin-accent-ink\)/',
            $css,
            'инициалы на аватаре в шапке должны быть тёмными (--admin-accent-ink)'
        );
        $this->assertMatchesRegularExpression(
            '/\.admin-header \.admin-avatar\{[^}]*background:\s*var\(--admin-toggle-on\)/',
            $css,
            'фон .admin-header .admin-avatar должен быть пастельным (--admin-toggle-on)'
        );
        $this->assertMatchesRegularExpression(
            '/\.admin-header \.admin-avatar\{[^}]*color:\s*var\(--admin-accent-ink\)/',
            $css,
            'инициалы .admin-header .admin-avatar должны быть тёмными (--admin-accent-ink)'
        );
    }

    public function test_nav_count_chip_and_bulk_use_ink(): void
    {
        $css = $this->builtAdminCss();

        $this->assertMatchesRegularExpression(
            '/\.admin-nav__count\{[^}]*color:\s*var\(--admin-accent-ink\)/',
            $css,
            'счётчик в меню должен быть --admin-accent-ink'
        );
        $this->assertMatchesRegularExpression(
            '/\.admin-chip\{[^}]*color:\s*var\(--admin-accent-ink\)/',
            $css,
            'текст чипа должен быть --admin-accent-ink'
        );
        $this->assertMatchesRegularExpression(
            '/\.admin-bulk\{[^}]*color:\s*var\(--admin-accent-ink\)/',
            $css,
            'текст панели массовых действий должен быть --admin-accent-ink'
        );
    }
}
