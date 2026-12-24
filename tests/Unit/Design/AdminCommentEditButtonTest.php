<?php

namespace Tests\Unit\Design;

use PHPUnit\Framework\TestCase;

/**
 * Форма редактирования комментария приходит из публичного rd-слоя
 * (.rd-btn.rd-btn--primary), а нормализация .admin-page задаёт
 * :where(button, input, select, textarea) { color: inherit } с той же
 * специфичностью и грузится позже — из-за этого надпись на оранжевой кнопке
 * становилась тёмной (--admin-ink). В админ-слое цвет нужно вернуть белым.
 */
class AdminCommentEditButtonTest extends TestCase
{
    public function test_admin_layer_forces_white_text_on_rd_primary_button(): void
    {
        $sass = (string) file_get_contents(dirname(__DIR__, 3) . '/resources/assets/sass/_admin.scss');

        $this->assertMatchesRegularExpression(
            '/\.admin-page\s+\.rd-comment-edit-form\s*\{[^}]*\.rd-btn--primary\s*\{[^}]*color:\s*(?:#fff(?:fff)?|white)/s',
            $sass,
            'В _admin.scss нет правила, возвращающего белый цвет текста .rd-btn--primary внутри .admin-page .rd-comment-edit-form'
        );
    }
}
