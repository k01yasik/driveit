<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\TestCase;

/**
 * Оптическая центровка подписи рядом с иконкой в боковом меню админки.
 *
 * Flex-центрирование выравнивает боксы, а не чернила: при 18px/24px (пункты
 * меню) визуальный центр строки лежит примерно на 1px выше центра бокса, и
 * подпись кажется поднятой относительно иконки. В макете (Dadmin, фрейм
 * 1586×992) подпись, наоборот, на ~0.4px ниже иконки, то есть расхождение с
 * макетом ~1.5px. Поэтому подпись меню опущена на 1px вниз.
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

    public function test_sidebar_label_is_shifted_down_by_one_pixel(): void
    {
        $scss = $this->scss('_admin.scss');

        $this->assertMatchesRegularExpression(
            '/\.admin-nav__label\s*\{([^{}]*)\}/s',
            $scss,
            'Не найден блок .admin-nav__label'
        );
        preg_match('/\.admin-nav__label\s*\{([^{}]*)\}/s', $scss, $block);

        $this->assertMatchesRegularExpression('/position\s*:\s*relative/', $block[1]);
        $this->assertMatchesRegularExpression('/top\s*:\s*1px/', $block[1]);
    }
}
