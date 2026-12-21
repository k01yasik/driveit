<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Оптическая центровка текста и иконок в админке.
 *
 * Flex-центрирование выравнивает боксы, а не чернила: визуальный центр строки
 * лежит примерно на 1px выше центра бокса (замер по скриншоту DPR 2: подпись
 * меню 18px/24px — 127.0 при центре строки 128.0; заголовок шапки 22px/28px —
 * 35.0 при центре шапки 36.0). Поэтому подписи и текст шапки опущены на 1px.
 *
 * Иконки Lucide тоже несимметричны по массе штриха (флажок с древком, пин,
 * столбики диаграммы), поэтому каждой иконке рядом с подписью задан свой
 * оптический сдвиг — подпись при этом остаётся на месте.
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

    public function test_sidebar_label_is_shifted_down_by_one_pixel(): void
    {
        $block = $this->block($this->scss('_admin.scss'), '.admin-nav__label');

        $this->assertMatchesRegularExpression('/position\s*:\s*relative/', $block);
        $this->assertMatchesRegularExpression('/top\s*:\s*1px/', $block);
    }

    public function test_header_texts_are_shifted_down_by_one_pixel(): void
    {
        $block = $this->block($this->scss('_admin.scss'), '.admin-header__site span');

        $this->assertMatchesRegularExpression('/position\s*:\s*relative/', $block);
        $this->assertMatchesRegularExpression('/top\s*:\s*1px/', $block);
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
            'nav car' => ['_admin.scss', '.admin-nav__icon svg[data-icon="car"]', '-1px'],
            'nav map-pin' => ['_admin.scss', '.admin-nav__icon svg[data-icon="map-pin"]', '1px'],
            'nav message-circle' => ['_admin.scss', '.admin-nav__icon svg[data-icon="message-circle"]', '-1px'],
            'nav flag' => ['_admin.scss', '.admin-nav__icon svg[data-icon="flag"]', '2px'],
            'nav bar-chart' => ['_admin.scss', '.admin-nav__icon svg[data-icon="bar-chart"]', '-2px'],
            'nav globe' => ['_admin.scss', '.admin-nav__icon svg[data-icon="globe"]', '-1px'],
            'moderation message-circle' => ['_admin-overview.scss', '.admin-moderation__icon svg[data-icon="message-circle"]', '-1px'],
            'moderation flag' => ['_admin-overview.scss', '.admin-moderation__icon svg[data-icon="flag"]', '1px'],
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
}
