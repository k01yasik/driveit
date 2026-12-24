<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\TestCase;

/**
 * Страж стилей редактора публикаций. После удаления легаси-слоя (_main.scss)
 * правила .text-editor* / .select-item* пропали из бандла: панели .select-item-sub
 * перестали скрываться и растянули тулбар на ~21 000 px (страница редактора
 * выросла до 23 000 px). Тест смотрит собранный CSS, который отдаётся браузеру.
 */
class AdminEditorStylesTest extends TestCase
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

    public function test_editor_blocks_are_defined_in_built_css(): void
    {
        $css = $this->builtAdminCss();

        foreach (['.text-editor', '.text-editor-toolbar', '.text-editor-body', '.select-item', '.select-item-sub', '.image-select-item-sub'] as $selector) {
            $this->assertSame(
                1,
                preg_match('/' . preg_quote($selector, '/') . '\s*[\{,\s]/', $css),
                "в собранном CSS нет правил для {$selector}"
            );
        }
    }

    public function test_editor_dropdown_panels_are_hidden_by_default(): void
    {
        $css = $this->builtAdminCss();

        foreach (['.select-item-sub', '.image-select-item-sub'] as $selector) {
            $pattern = '/(^|\})([^{}]*' . preg_quote($selector, '/') . '(?![\w-])[^{}]*)\{[^}]*display:\s*none/';
            $this->assertSame(
                1,
                preg_match($pattern, $css),
                "{$selector} должен быть скрыт по умолчанию (иначе тулбар редактора растягивается)"
            );
        }
    }

    public function test_editor_toolbar_is_a_horizontal_row(): void
    {
        $css = $this->builtAdminCss();

        $this->assertSame(
            1,
            preg_match('/\.text-editor-toolbar\s*\{[^}]*display:\s*flex/', $css),
            'тулбар редактора должен быть flex-строкой иконок'
        );
    }
}
