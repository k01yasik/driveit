<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\TestCase;

/**
 * Сайдбар: меню из 18 пунктов + 3 группы не помещалось в 828 px (высота окна 900),
 * и иллюстрация внизу уезжала ниже сгиба (top 1113). Теперь иллюстрация — отдельная
 * непрокручиваемая часть сайдбара (flex-колонка), а скроллится только список разделов.
 */
class AdminSidebarLayoutTest extends TestCase
{
    private function builtAdminCss(): string
    {
        $root = dirname(__DIR__, 3);
        $manifest = json_decode((string) file_get_contents($root . '/public/build/manifest.json'), true);
        $file = $manifest['resources/assets/sass/app.scss']['file'] ?? null;
        $this->assertIsString($file, 'в манифесте Vite нет записи resources/assets/sass/app.scss');

        return (string) file_get_contents($root . '/public/build/' . $file);
    }

    public function test_sidebar_is_a_flex_column_with_hidden_overflow(): void
    {
        $css = $this->builtAdminCss();

        $this->assertSame(1, preg_match('/\.admin-sidebar\s*\{([^}]*)\}/', $css, $match), 'в CSS нет .admin-sidebar');
        $this->assertStringContainsString('display:flex', $match[1]);
        $this->assertStringContainsString('flex-direction:column', $match[1]);
        $this->assertStringContainsString('overflow:hidden', $match[1], 'Сайдбар не должен прокручиваться целиком — иначе иллюстрация уезжает за сгиб');
    }

    public function test_only_the_nav_scrolls(): void
    {
        $css = $this->builtAdminCss();

        $this->assertSame(1, preg_match('/\.admin-sidebar__nav\s*\{([^}]*)\}/', $css, $match), 'в CSS нет .admin-sidebar__nav');
        $this->assertStringContainsString('overflow-y:auto', $match[1]);
        $this->assertMatchesRegularExpression('/flex:\s*(auto|1)/', $match[1]);
    }

    public function test_sidebar_art_is_not_shrinking(): void
    {
        $css = $this->builtAdminCss();

        $this->assertSame(1, preg_match('/\.admin-sidebar__art\s*\{([^}]*)\}/', $css, $match), 'в CSS нет .admin-sidebar__art');
        $this->assertMatchesRegularExpression('/flex:\s*(none|0\s+0\s+auto)|flex-shrink:\s*0/', $match[1]);
    }
}
