<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\TestCase;

/**
 * Страж вертикального ритма rd-слоя (см. resources/assets/sass/_rhythm.scss).
 *
 * Базовая единица — 4px: отступы (margin / padding / gap) кратны 4px,
 * интерлиньяж — px, кратный 4px (или 1 у иконочных глифов). Значения 1–3px
 * допустимы только как декоративные сдвиги-«волоски».
 */
class VerticalRhythmTest extends TestCase
{
    private const UNIT = 4;

    private function sassDir(): string
    {
        return dirname(__DIR__, 3) . '/resources/assets/sass';
    }

    /**
     * @return array<string, string> имя файла => текст без комментариев
     */
    private function rdFiles(): array
    {
        $files = [];
        foreach (glob($this->sassDir() . '/_rd-*.scss') as $path) {
            $text = (string) file_get_contents($path);
            $text = (string) preg_replace('#/\*.*?\*/#s', '', $text);
            $text = (string) preg_replace('#(?m)//.*$#', '', $text);
            $files[basename($path)] = $text;
        }

        $this->assertNotEmpty($files, 'rd-слой SCSS не найден');

        return $files;
    }

    public function test_spacing_values_sit_on_the_four_pixel_grid(): void
    {
        $offGrid = [];

        foreach ($this->rdFiles() as $file => $text) {
            preg_match_all(
                '/\b(?:margin|padding|gap|row-gap|column-gap)(?:-(?:top|right|bottom|left|inline|block|inline-start|inline-end|block-start|block-end))?\s*:\s*([^;{}]+)/',
                $text,
                $matches,
                PREG_SET_ORDER
            );

            foreach ($matches as $match) {
                $value = $match[1];
                preg_match_all('/(-?\d+(?:\.\d+)?)px/', $value, $numbers, PREG_OFFSET_CAPTURE);

                foreach ($numbers[1] as [$number, $offset]) {
                    $before = substr($value, 0, $offset);
                    if (substr_count($before, '(') > substr_count($before, ')')) {
                        continue; // внутри calc()/clamp() — там своя арифметика
                    }

                    $px = (float) $number;
                    if (abs($px) >= self::UNIT && fmod($px, self::UNIT) != 0.0) {
                        $offGrid[] = sprintf('%s: %s', $file, trim($match[0]));
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($offGrid)), 'Отступы вне сетки 4px');
    }

    public function test_line_heights_are_pixel_multiples_of_the_grid(): void
    {
        $offGrid = [];

        foreach ($this->rdFiles() as $file => $text) {
            preg_match_all('/line-height\s*:\s*([^;{}]+)/', $text, $matches);

            foreach ($matches[1] as $value) {
                $value = trim($value);
                if ($value === '1') {
                    continue; // иконочные глифы и логотип
                }

                if (preg_match('/^(\d+)px$/', $value, $m) && (int) $m[1] % self::UNIT === 0) {
                    continue;
                }

                $offGrid[] = sprintf('%s: line-height: %s', $file, $value);
            }
        }

        $this->assertSame([], array_values(array_unique($offGrid)), 'Интерлиньяж вне сетки 4px');
    }

    public function test_font_shorthands_carry_a_grid_line_height(): void
    {
        $offGrid = [];

        foreach ($this->rdFiles() as $file => $text) {
            preg_match_all('/font\s*:\s*([^;{}]+)/', $text, $matches);

            foreach ($matches[1] as $value) {
                if (! preg_match('#(\d+)px/(\S+)#', $value, $m)) {
                    continue; // font: inherit и прочее без размера
                }

                if (preg_match('/^(\d+)px$/', $m[2], $lh) && (int) $lh[1] % self::UNIT === 0) {
                    continue;
                }

                $offGrid[] = sprintf('%s: font: %s', $file, trim($value));
            }
        }

        $this->assertSame([], array_values(array_unique($offGrid)), 'font shorthand с интерлиньяжем вне сетки');
    }

    public function test_rhythm_tokens_are_used_for_typography(): void
    {
        $files = $this->rdFiles();
        $usesMixin = 0;
        foreach ($files as $text) {
            $usesMixin += substr_count($text, '@include rd-text(');
        }

        $this->assertGreaterThan(50, $usesMixin, 'Типографика rd-слоя должна задаваться через rd-text()');
    }
}
