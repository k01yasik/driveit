<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\TestCase;

/**
 * Мобильная вёрстка админки: горизонтальный скролл всей страницы на списках
 * (Публикации 651 px, Пользователи 667, Категории 703, Комментарии 571, Бортжурналы 647,
 * Жалобы 666, Журнал 569, SEO 511 при вьюпорте 390) и обрезанные вкладки на 1440 px.
 *
 * Причина скролла — визуально скрытые span (position: absolute) внутри
 * .admin-table-wrap: обёртка не была position: relative, и absolute-элемент
 * позиционировался от документа, растягивая scrollWidth. Плюс .admin-tabs
 * с overflow-x: auto и скрытым скроллбаром обрезали вкладки.
 */
class AdminMobileOverflowTest extends TestCase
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

    public function test_table_scroll_wrapper_contains_absolute_children(): void
    {
        $css = $this->builtAdminCss();

        $this->assertSame(
            1,
            preg_match('/\.admin-table-wrap\s*\{[^}]*position:\s*relative/', $css),
            '.admin-table-wrap должен быть position: relative — иначе absolute-элементы (.admin-visually-hidden) выходят за скролл-контейнер и растягивают страницу'
        );
    }

    public function test_tabs_wrap_instead_of_clipping(): void
    {
        $css = $this->builtAdminCss();

        $this->assertSame(
            1,
            preg_match('/\.admin-tabs\s*\{[^}]*flex-wrap:\s*wrap/', $css),
            '.admin-tabs должны переноситься (flex-wrap: wrap), а не обрезать вкладки'
        );
        $this->assertSame(
            0,
            preg_match('/\.admin-tabs\s*\{[^}]*overflow-x:\s*(auto|scroll)/', $css),
            'у .admin-tabs не должно быть overflow-x: auto со скрытым скроллбаром'
        );
    }
}
