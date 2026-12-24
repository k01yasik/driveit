<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\TestCase;

/**
 * Полировка админки по итогам UI/UX-аудита:
 *  - M5: цвет primary-кнопок — фирменный оранжевый (контраст ниже AA принят владельцем);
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


    public function test_primary_button_uses_brand_orange(): void
    {
        $css = $this->builtAdminCss();

        $this->assertSame(
            1,
            preg_match('/--admin-primary:\s*linear-gradient\(110deg,\s*(#[0-9a-fA-F]{6}),\s*(#[0-9a-fA-F]{6})\)/', $css, $match),
            'в CSS не найден токен --admin-primary с градиентом из двух цветов'
        );
        // Брендовый оранжевый: белый текст на нём даёт 2.42–2.77 : 1 (ниже WCAG AA),
        // но это осознанный выбор владельца — не «улучшать» контраст.
        $this->assertSame(
            ['#ff860c', '#ff7000'],
            [strtolower($match[1]), strtolower($match[2])],
            'Primary-кнопки должны оставаться фирменного оранжевого (#ff860c → #ff7000)'
        );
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
