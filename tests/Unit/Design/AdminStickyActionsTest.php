<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\TestCase;

/**
 * M8: на длинных формах («Оформление» 3890 px, «Настройки») кнопка сохранения
 * уезжала при скролле. Шапка страницы (.admin-page-head) и подвал формы
 * оформления (.admin-appearance__footer) должны прилипать.
 */
class AdminStickyActionsTest extends TestCase
{
    private function builtAdminCss(): string
    {
        $root = dirname(__DIR__, 3);
        $manifest = json_decode((string) file_get_contents($root . '/public/build/manifest.json'), true);
        $file = $manifest['resources/assets/sass/app.scss']['file'] ?? null;
        $this->assertIsString($file, 'в манифесте Vite нет записи resources/assets/sass/app.scss');

        return (string) file_get_contents($root . '/public/build/' . $file);
    }

    public function test_page_head_is_sticky_below_the_header(): void
    {
        $css = $this->builtAdminCss();

        $this->assertSame(1, preg_match('/\.admin-page-head\s*\{([^}]*)\}/', $css, $match), 'в CSS нет .admin-page-head');
        $this->assertStringContainsString('position:sticky', $match[1], '.admin-page-head должен быть sticky — иначе «Сохранить изменения» уезжает');
        $this->assertStringContainsString('top:var(--admin-header-height)', $match[1]);
    }

    public function test_appearance_footer_is_sticky_to_bottom(): void
    {
        $css = $this->builtAdminCss();

        $this->assertSame(1, preg_match('/\.admin-appearance__footer\s*\{([^}]*)\}/', $css, $match), 'в CSS нет .admin-appearance__footer');
        $this->assertStringContainsString('position:sticky', $match[1]);
        $this->assertStringContainsString('bottom:0', $match[1]);
    }
}
