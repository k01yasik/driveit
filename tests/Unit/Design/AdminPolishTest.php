<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\TestCase;

/**
 * Полировка админки по итогам UI/UX-аудита:
 *  - M5: белый текст на оранжевом градиенте primary-кнопок давал 2.42–2.77 : 1 (нужно ≥ 4.5);
 *  - M3: таблицы с min-width 1120–1140 px не влезали в контейнер 1114 px на 1440 → лишний скролл;
 *  - M4: заголовки страниц в SEO-таблице рвались посреди слова («Пользов/атели»).
 * Тест смотрит собранный CSS, который отдаётся браузеру.
 */
class AdminPolishTest extends TestCase
{
    private function builtAdminCss(): string
    {
        $root = dirname(__DIR__, 3);
        $manifest = json_decode((string) file_get_contents($root . '/public/build/manifest.json'), true);
        $file = $manifest['resources/assets/sass/app.scss']['file'] ?? null;
        $this->assertIsString($file, 'в манифесте Vite нет записи resources/assets/sass/app.scss');
        $css = (string) file_get_contents($root . '/public/build/' . $file);
        $this->assertNotSame('', $css);

        return $css;
    }

    private function luminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        $channels = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];

        $parts = array_map(static function (int $channel): float {
            $value = $channel / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, $channels);

        return 0.2126 * $parts[0] + 0.7152 * $parts[1] + 0.0722 * $parts[2];
    }

    private function contrast(string $foreground, string $background): float
    {
        $first = $this->luminance($foreground);
        $second = $this->luminance($background);

        return (max($first, $second) + 0.05) / (min($first, $second) + 0.05);
    }

    public function test_primary_button_gradient_meets_wcag_aa_with_white_text(): void
    {
        $css = $this->builtAdminCss();

        $this->assertSame(
            1,
            preg_match('/--admin-primary:\s*linear-gradient\([^;]*?(#[0-9a-fA-F]{6})[^;]*?(#[0-9a-fA-F]{6})/', $css, $match),
            'в CSS не найден токен --admin-primary с градиентом из двух цветов'
        );

        foreach ([$match[1], $match[2]] as $color) {
            $ratio = $this->contrast('#ffffff', $color);
            $this->assertGreaterThanOrEqual(
                4.5,
                $ratio,
                sprintf('Primary-кнопка: белый текст на %s даёт %.2f : 1 — ниже WCAG AA (4.5)', $color, $ratio)
            );
        }
    }

    public function test_admin_tables_fit_the_desktop_content_column(): void
    {
        $css = $this->builtAdminCss();
        $classes = [
            'admin-posts-table', 'admin-journals-table', 'admin-routes-table', 'admin-users-table',
            'admin-reports-table', 'admin-comments-table', 'admin-content-table', 'admin-seo-table',
        ];

        foreach ($classes as $class) {
            if (! preg_match('/\.' . $class . '\s*\{([^}]*)\}/', $css, $match)) {
                continue;
            }
            if (! preg_match('/min-width:\s*(\d+)px/', $match[1], $width)) {
                continue;
            }
            $this->assertLessThanOrEqual(
                1100,
                (int) $width[1],
                sprintf('.%s: min-width %s px не влезает в контейнер (1114 px на 1440) — лишний горизонтальный скролл', $class, $width[1])
            );
        }
    }

    public function test_admin_cell_title_breaks_by_words_not_mid_word(): void
    {
        $css = $this->builtAdminCss();

        $this->assertSame(1, preg_match('/\.admin-cell-title\s*\{([^}]*)\}/', $css, $match), 'в CSS нет .admin-cell-title');
        $this->assertStringNotContainsString(
            'overflow-wrap:anywhere',
            $match[1],
            '.admin-cell-title с overflow-wrap: anywhere рвёт слова посреди слова («Пользов/атели»)'
        );
        $this->assertMatchesRegularExpression('/overflow-wrap:\s*break-word|word-break:\s*normal/', $match[1]);
    }
}
