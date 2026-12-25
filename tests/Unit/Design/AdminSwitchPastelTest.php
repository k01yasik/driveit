<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\TestCase;

/**
 * Тумблер (switch) в админке: включённый трек был ярким акцентом #500BC8 — владелец
 * попросил пастель и утвердил вариант «Лаванда с обводкой»: трек #B9A7F2,
 * обводка трека и бегунка #9480E0 (контраст белого бегунка к обводке 3.27 : 1 —
 * выше требуемых WCAG 3 : 1 для нетекстовых элементов, тогда как бегунок к самому
 * треку даёт лишь 2.13 : 1).
 */
class AdminSwitchPastelTest extends TestCase
{
    private function builtAdminCss(): string
    {
        $root = dirname(__DIR__, 3);
        $manifest = json_decode((string) file_get_contents($root . '/public/build/manifest.json'), true);
        $file = $manifest['resources/assets/sass/app.scss']['file'] ?? null;
        $this->assertIsString($file, 'в манифесте Vite нет записи resources/assets/sass/app.scss');

        return (string) file_get_contents($root . '/public/build/' . $file);
    }

    public function test_switch_on_track_uses_approved_pastel_with_ring(): void
    {
        $css = $this->builtAdminCss();

        $this->assertMatchesRegularExpression(
            '/--admin-switch-on:\s*#b9a7f2/i',
            $css,
            'Токен --admin-switch-on должен быть утверждённой лавандой #B9A7F2'
        );
        $this->assertMatchesRegularExpression(
            '/--admin-switch-on-ring:\s*#9480e0/i',
            $css,
            'Токен --admin-switch-on-ring должен быть #9480E0'
        );

        $this->assertMatchesRegularExpression(
            '/input:checked\+\.admin-switch__track\{[^}]*background:\s*var\(--admin-switch-on\)/',
            $css,
            'Включённый трек тумблера должен краситься в --admin-switch-on'
        );
        $this->assertMatchesRegularExpression(
            '/input:checked\+\.admin-switch__track\{[^}]*box-shadow:[^}]*var\(--admin-switch-on-ring\)/',
            $css,
            'У включённого трека должна быть обводка --admin-switch-on-ring'
        );
        $this->assertMatchesRegularExpression(
            '/input:checked\+\.admin-switch__track::?after\{[^}]*box-shadow:[^}]*var\(--admin-switch-on-ring\)/',
            $css,
            'У бегунка во включённом состоянии должна быть обводка --admin-switch-on-ring'
        );
    }

    public function test_switch_track_no_longer_uses_bright_accent(): void
    {
        $css = $this->builtAdminCss();

        $this->assertStringNotContainsString(
            'background:var(--admin-accent)}',
            $this->extractRule($css, 'input:checked+.admin-switch__track'),
            'Трек тумблера всё ещё красится в яркий акцент'
        );
    }

    private function extractRule(string $css, string $selector): string
    {
        return preg_match('/' . preg_quote($selector, '/') . '\{([^}]*)\}/', $css, $m) ? $m[0] : '';
    }
}
