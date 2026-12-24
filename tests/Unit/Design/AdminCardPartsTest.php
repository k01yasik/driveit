<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\TestCase;

/**
 * Стили «частей карточки» (.admin-card__head/__title/__sub/__body/__foot)
 * отсутствовали в сборке: на страницах бортжурналов, маршрутов и жалоб шапка
 * и тело карточки лежали вплотную к рамке, а в сетке .admin-grid вторая карточка
 * съезжала вниз на 16 px (.admin-card + .admin-card) и вторая колонка формы —
 * на 18 px (.admin-field + .admin-field).
 */
class AdminCardPartsTest extends TestCase
{
    private function builtAdminCss(): string
    {
        $root = dirname(__DIR__, 3);
        $manifest = json_decode((string) file_get_contents($root . '/public/build/manifest.json'), true);
        $file = $manifest['resources/assets/sass/app.scss']['file'] ?? null;
        $this->assertIsString($file, 'в манифесте Vite нет записи resources/assets/sass/app.scss');

        return (string) file_get_contents($root . '/public/build/' . $file);
    }

    public function test_card_head_has_padding_and_separator(): void
    {
        $css = $this->builtAdminCss();

        $this->assertSame(1, preg_match('/\.admin-card__head\s*\{([^}]*)\}/', $css, $match), 'в CSS нет .admin-card__head');
        $this->assertStringContainsString('padding:20px 24px', $match[1]);
        $this->assertStringContainsString('border-bottom', $match[1]);
    }

    public function test_card_body_has_padding(): void
    {
        $css = $this->builtAdminCss();

        $this->assertSame(1, preg_match('/\.admin-card__body\s*\{([^}]*)\}/', $css, $match), 'в CSS нет .admin-card__body');
        $this->assertStringContainsString('padding:20px 24px', $match[1]);
    }

    public function test_card_foot_is_a_wrapping_row(): void
    {
        $css = $this->builtAdminCss();

        $this->assertSame(1, preg_match('/\.admin-card__foot\s*\{([^}]*)\}/', $css, $match), 'в CSS нет .admin-card__foot');
        $this->assertStringContainsString('flex-wrap:wrap', $match[1]);
        $this->assertStringContainsString('border-top', $match[1]);
    }

    public function test_cards_in_grid_and_fields_in_row_do_not_get_stacked_margins(): void
    {
        $css = $this->builtAdminCss();

        $this->assertMatchesRegularExpression(
            '/\.admin-grid>\s*\.admin-card\+\s*\.admin-card\s*\{[^}]*margin-top:0/',
            $css,
            'Вторая карточка в .admin-grid не должна съезжать вниз на 16 px'
        );
        $this->assertMatchesRegularExpression(
            '/\.admin-row-2>\s*\.admin-field\+\s*\.admin-field\s*\{[^}]*margin-top:0/',
            $css,
            'Вторая колонка в .admin-row-2 не должна съезжать вниз на 18 px'
        );
    }
}
