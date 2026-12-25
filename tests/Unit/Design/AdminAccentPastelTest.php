<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\TestCase;

/**
 * Пастельная лаванда распространена на весь акцент админки (владелец: «распространи
 * и на остальные элементы»): яркий фиолетовый #500BC8 заменён семейством токенов.
 *
 * - --admin-accent       #9480e0 — обводки, границы, фокус-кольца, графики (3.27 : 1 на белом)
 * - --admin-accent-soft  #b9a7f2 — пастельные декоративные полосы/заливки (как трек тумблера)
 * - --admin-accent-ink   #4a2d9c — текст, ссылки, иконки (7.9 : 1 на белом, 7.1 : 1 на тинте)
 *   Пастель для текста не годится: #b9a7f2 на белом даёт 2.13 : 1.
 */
class AdminAccentPastelTest extends TestCase
{
    private function builtAdminCss(): string
    {
        $root = dirname(__DIR__, 3);
        $manifest = json_decode((string) file_get_contents($root . '/public/build/manifest.json'), true);
        $file = $manifest['resources/assets/sass/app.scss']['file'] ?? null;
        $this->assertIsString($file, 'в манифесте Vite нет записи resources/assets/sass/app.scss');

        return (string) file_get_contents($root . '/public/build/' . $file);
    }

    public function test_accent_tokens_form_a_pastel_family(): void
    {
        $css = $this->builtAdminCss();

        $this->assertMatchesRegularExpression('/--admin-accent:\s*#9480e0/i', $css, 'обводка/фокус — #9480E0');
        $this->assertMatchesRegularExpression('/--admin-accent-soft:\s*#b9a7f2/i', $css, 'пастельная заливка — #B9A7F2');
        $this->assertMatchesRegularExpression('/--admin-accent-ink:\s*#4a2d9c/i', $css, 'текст/ссылки — #4A2D9C');
        $this->assertMatchesRegularExpression('/--admin-accent-ink-hover:\s*#3a2380/i', $css, 'ховер текста — #3A2380');

        $this->assertStringNotContainsString('#500bc8', strtolower($css), 'в админке остался яркий фиолетовый #500BC8');
        $this->assertStringNotContainsString('#4109a5', strtolower($css), 'в админке остался #4109A5');
        $this->assertStringNotContainsString('rgba(80,11,200', str_replace(' ', '', strtolower($css)), 'осталась тень фокуса старого акцента rgba(80, 11, 200, …)');
    }

    public function test_text_and_links_use_dark_ink(): void
    {
        $css = $this->builtAdminCss();

        $this->assertMatchesRegularExpression(
            '/\.admin-panel__link\{[^}]*color:\s*var\(--admin-accent-ink\)/',
            $css,
            'ссылки в панелях должны быть var(--admin-accent-ink)'
        );
        $this->assertMatchesRegularExpression(
            '/\.admin-cell-link\{[^}]*color:\s*var\(--admin-accent-ink\)/',
            $css,
            'ссылки в таблицах должны быть var(--admin-accent-ink)'
        );
        $this->assertDoesNotMatchRegularExpression(
            '/(?<![-\w])color:\s*var\(--admin-accent\)/',
            $css,
            'где-то текст/иконка всё ещё красится в цвет обводки var(--admin-accent)'
        );
    }

    public function test_focus_and_borders_use_ring_and_blockquote_uses_soft(): void
    {
        $css = $this->builtAdminCss();

        $this->assertStringNotContainsString(
            'color:var(--admin-accent-hover)',
            $css,
            'ховер текста должен быть var(--admin-accent-ink-hover)'
        );
        $this->assertMatchesRegularExpression(
            '/blockquote\{[^}]*border-left:\s*4px solid var\(--admin-accent-soft\)/',
            $css,
            'декоративная полоса цитаты в редакторе — пастельная var(--admin-accent-soft)'
        );
        $this->assertMatchesRegularExpression(
            '/:focus-visible\{[^}]*outline:\s*2px solid var\(--admin-accent\)/',
            $css,
            'фокус-кольцо должно использовать var(--admin-accent) (#9480E0)'
        );
    }

    public function test_attendance_chart_uses_ring_color(): void
    {
        $blade = (string) file_get_contents(dirname(__DIR__, 3) . '/resources/views/admin/overview/partials/attendance-chart.blade.php');

        $this->assertStringNotContainsString('#500BC8', $blade, 'график посещаемости всё ещё в ярком #500BC8');
        $this->assertStringContainsString('#9480E0', $blade, 'линия и точки графика должны быть #9480E0');
    }
}
