<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Типографика и оптическая центровка админки.
 *
 * Шрифт админки — системный sans (system-ui). В макете Dadmin (фрейм 1586×992)
 * подписи меню и заголовок шапки крупнее, чем давал 18px/22px на Liberation Sans
 * (Arial-метрики): «Публикации» 106px против 99px, «Панель управления» 231px
 * против 214px. Поэтому меню — 20px, заголовок шапки — 24px, поиск, ссылка
 * «Открыть сайт» и подписи строк «На модерации» — 18px.
 *
 * При этих размерах подпись меню центрируется в строке сама, а где ink-центр
 * всё же уходит от центра бокса, сдвигается текст (на 1px) или иконка — у
 * контурных глифов масса штриха смещена (флажок с древком, пин, столбики).
 * Замер — по скриншоту DPR 2: центроид тёмных пикселей текста против центра
 * строки/иконки.
 */
class AdminLabelOpticsTest extends TestCase
{
    private function scss(string $file): string
    {
        $path = dirname(__DIR__, 3) . '/resources/assets/sass/' . $file;
        $this->assertFileExists($path);

        $text = (string) file_get_contents($path);
        $text = (string) preg_replace('#/\*.*?\*/#s', '', $text);

        return (string) preg_replace('#(?m)//.*$#', '', $text);
    }

    private function block(string $scss, string $selector): string
    {
        $pattern = '/' . preg_quote($selector, '/') . '\s*\{([^{}]*)\}/s';
        $this->assertMatchesRegularExpression($pattern, $scss, "Не найден блок {$selector}");
        preg_match($pattern, $scss, $m);

        return $m[1];
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function fontSizes(): array
    {
        return [
            'меню' => ['_admin.scss', '/\.admin-nav__link\s*\{.*?font-size\s*:\s*20px\s*;/s'],
            'заголовок шапки' => ['_admin.scss', '/\.admin-header__caption\s*\{[^{}]*font-size\s*:\s*24px\s*;/s'],
            'ссылка «Открыть сайт»' => ['_admin.scss', '/\.admin-header__site\s*\{.*?font-size\s*:\s*18px\s*;/s'],
        ];
    }

    #[DataProvider('fontSizes')]
    public function test_admin_text_sizes_match_the_mockup(string $file, string $pattern): void
    {
        $this->assertMatchesRegularExpression(
            $pattern,
            $this->scss($file),
            "Размер текста не совпадает с макетом: {$file} {$pattern}"
        );
    }

    public function test_search_input_font_size(): void
    {
        $this->assertMatchesRegularExpression(
            '/\.admin-header__search\s*\{.*?input\s*\{[^{}]*font-size\s*:\s*18px\s*;/s',
            $this->scss('_admin.scss')
        );
    }

    public function test_sidebar_row_leaves_room_for_the_longest_label(): void
    {
        $scss = $this->scss('_admin.scss');

        // «Комментарии» при 20px — 137px; при 252px строки и бейдже 32px
        // зазор 18px и отступы 14/4 дают 141px под подпись.
        $this->assertMatchesRegularExpression('/\.admin-nav__link\s*\{.*?gap\s*:\s*18px\s*;/s', $scss);
        $this->assertMatchesRegularExpression('/\.admin-nav__link\s*\{.*?padding\s*:\s*0\s+4px\s+0\s+14px\s*;/s', $scss);
    }

    public function test_sidebar_label_needs_no_optical_shift_at_twenty_pixels(): void
    {
        $block = $this->block($this->scss('_admin.scss'), '.admin-nav__label');

        $this->assertDoesNotMatchRegularExpression('/\btop\s*:/', $block);
    }

    public function test_header_site_link_text_is_raised_by_one_pixel(): void
    {
        $block = $this->block($this->scss('_admin.scss'), '.admin-header__site span');

        $this->assertMatchesRegularExpression('/position\s*:\s*relative\s*;/', $block);
        $this->assertMatchesRegularExpression('/top\s*:\s*-1px\s*;/', $block);
    }

    public function test_moderation_label_is_larger_and_raised_by_one_pixel(): void
    {
        $scss = $this->scss('_admin-overview.scss');
        $pattern = '/&__label\s*\{([^{}]*)\}/s';

        preg_match_all($pattern, $scss, $blocks);
        $block = '';
        foreach ($blocks[1] as $candidate) {
            if (str_contains($candidate, 'top: -1px')) {
                $block = $candidate;
                break;
            }
        }

        $this->assertNotSame('', $block, 'Блок &__label с оптическим сдвигом не найден');
        $this->assertMatchesRegularExpression('/font-size\s*:\s*18px\s*;/', $block);
        $this->assertMatchesRegularExpression('/position\s*:\s*relative\s*;/', $block);
        $this->assertMatchesRegularExpression('/top\s*:\s*-1px\s*;/', $block);
    }

    public function test_icon_component_exposes_its_name_for_optical_tuning(): void
    {
        $blade = (string) file_get_contents(
            dirname(__DIR__, 3) . '/resources/views/components/admin/icon.blade.php'
        );

        $this->assertStringContainsString('data-icon="{{ $name }}"', $blade);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function iconOffsets(): array
    {
        return [
            'меню: авто' => ['_admin.scss', '.admin-nav__icon svg[data-icon="car"]', '-1px'],
            'меню: пин' => ['_admin.scss', '.admin-nav__icon svg[data-icon="map-pin"]', '1px'],
            'меню: облачко' => ['_admin.scss', '.admin-nav__icon svg[data-icon="message-circle"]', '-1px'],
            'меню: флажок' => ['_admin.scss', '.admin-nav__icon svg[data-icon="flag"]', '2px'],
            'меню: столбики' => ['_admin.scss', '.admin-nav__icon svg[data-icon="bar-chart"]', '-2px'],
            'модерация: облачко' => ['_admin-overview.scss', '.admin-moderation__icon svg[data-icon="message-circle"]', '-1px'],
            'модерация: флажок' => ['_admin-overview.scss', '.admin-moderation__icon svg[data-icon="flag"]', '2px'],
        ];
    }

    #[DataProvider('iconOffsets')]
    public function test_icons_are_optically_centered_on_the_label(
        string $file,
        string $selector,
        string $shift
    ): void {
        $block = $this->block($this->scss($file), $selector);

        $this->assertMatchesRegularExpression(
            '/transform\s*:\s*translateY\(\s*' . preg_quote($shift, '/') . '\s*\)/',
            $block,
            "Иконка {$selector} должна быть сдвинута на {$shift}"
        );
    }

    public function test_globe_icon_needs_no_optical_shift(): void
    {
        $this->assertStringNotContainsString(
            'data-icon="globe"',
            $this->scss('_admin.scss')
        );
    }
}
