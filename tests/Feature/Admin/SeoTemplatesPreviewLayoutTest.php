<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Страница «Предпросмотр SEO-шаблонов» (/admin/seo/templates/preview) оформлена
 * как вкладка «Шаблоны»: заголовок один (из admin-title), карточка .admin-seo-card
 * с двумя .admin-settings-col по три .admin-settings-group, в каждой — сниппет
 * .admin-seo-preview, кнопка «К шаблонам» — в шапке страницы.
 * Раньше был дубль h1 внутри .admin-content-card без padding, панели с inline-стилями
 * и браузерной типографикой, а кнопка приклеена к нижнему углу карточки.
 */
class SeoTemplatesPreviewLayoutTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'seo.preview.admin',
            'email' => 'seo.preview.admin@example.com',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    public function test_preview_page_uses_settings_columns_snippets_and_header_action(): void
    {
        $html = $this->actingAs($this->admin)
            ->get(route('admin.seo.templates.preview'))
            ->assertOk()
            ->getContent();

        $xpath = $this->xpath($html);

        // Заголовок страницы ровно один — h1 из layouts.admin.
        $h1 = $xpath->query('//h1');
        $this->assertSame(1, $h1->length, 'На странице должен быть ровно один h1');
        $this->assertSame('Предпросмотр SEO-шаблонов', trim($h1->item(0)->textContent));

        // Кнопка «К шаблонам» — в шапке страницы, а не внутри карточки.
        $actions = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " admin-page-actions ")]');
        $this->assertSame(1, $actions->length, 'Не найдена шапка страницы с действиями');
        $back = $xpath->query(
            './/a[@href="' . route('admin.seo.templates') . '"][contains(@class,"admin-btn--secondary")]',
            $actions->item(0)
        );
        $this->assertSame(1, $back->length, 'В шапке нет кнопки «К шаблонам»');
        $this->assertStringContainsString('К шаблонам', $back->item(0)->textContent);
        $this->assertSame(
            1,
            $xpath->query('.//svg[@data-icon="arrow-left"]', $back->item(0))->length,
            'У кнопки «К шаблонам» нет иконки arrow-left'
        );

        // Карточка — .admin-card.admin-seo-card, без дубля заголовка и inline-стилей.
        $card = $xpath->query('//section[contains(concat(" ", normalize-space(@class), " "), " admin-seo-card ")]');
        $this->assertSame(1, $card->length, 'Не найдена карточка .admin-seo-card');
        $this->assertSame(
            0,
            $xpath->query('.//h1', $card->item(0))->length,
            'Внутри карточки не должно быть второго h1'
        );
        $this->assertSame(
            0,
            $xpath->query('.//*[@style]', $card->item(0))->length,
            'В разметке страницы не должно быть inline-стилей'
        );
        $this->assertSame(
            0,
            $xpath->query('.//a[@href="' . route('admin.seo.templates') . '"]', $card->item(0))->length,
            'Ссылка «К шаблонам» не должна дублироваться внутри карточки'
        );

        // Сетка: две колонки .admin-settings-col по три группы.
        $grid = $xpath->query('./div[contains(concat(" ", normalize-space(@class), " "), " admin-settings-grid ")]', $card->item(0));
        $this->assertSame(1, $grid->length, 'В карточке нет .admin-settings-grid');
        $this->assertSame(
            0,
            $xpath->query('./section[contains(@class,"admin-settings-group")]', $grid->item(0))->length,
            'Группы не должны быть прямыми детьми .admin-settings-grid'
        );
        $cols = $xpath->query('./div[contains(concat(" ", normalize-space(@class), " "), " admin-settings-col ")]', $grid->item(0));
        $this->assertSame(2, $cols->length, 'Ожидаются две колонки .admin-settings-col');

        $expectedTitles = [
            ['Публикации', 'Бортжурналы', 'Маршруты'],
            ['Категории', 'Профили пользователей', 'Страницы пагинации'],
        ];

        foreach ($cols as $colIndex => $col) {
            $groups = $xpath->query('./section[contains(concat(" ", normalize-space(@class), " "), " admin-settings-group ")]', $col);
            $this->assertSame(3, $groups->length, 'В колонке должно быть три группы');

            $titles = [];
            foreach ($groups as $group) {
                $head = $xpath->query('./div[contains(@class,"admin-settings-group__head")]/h2[contains(@class,"admin-settings-group__title")]', $group);
                $this->assertSame(1, $head->length, 'У группы нет шапки с заголовком');
                $titles[] = trim($head->item(0)->textContent);

                $preview = $xpath->query('./div[contains(concat(" ", normalize-space(@class), " "), " admin-seo-preview ")]', $group);
                $this->assertSame(1, $preview->length, 'У группы нет сниппета .admin-seo-preview');
                $title = $xpath->query('./strong[contains(@class,"admin-seo-preview__title")]', $preview->item(0));
                $description = $xpath->query('./span[contains(@class,"admin-seo-preview__description")]', $preview->item(0));
                $this->assertSame(1, $title->length, 'В сниппете нет Title');
                $this->assertSame(1, $description->length, 'В сниппете нет Description');
                $this->assertNotSame('', trim($title->item(0)->textContent), 'Пустой Title в предпросмотре');
                $this->assertNotSame('', trim($description->item(0)->textContent), 'Пустое Description в предпросмотре');
            }
            $this->assertSame($expectedTitles[$colIndex], $titles);
        }
    }

    public function test_preview_page_shows_rendered_sample_titles(): void
    {
        $this->actingAs($this->admin)->get(route('admin.seo.templates.preview'))
            ->assertOk()
            ->assertSee('Замена масла своими руками — DriveIt')
            ->assertSee('По Карелии на машине — маршрут');
    }

    private function xpath(string $html): \DOMXPath
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        return new \DOMXPath($dom);
    }
}
