<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Страница «SEO · Шаблоны» (/admin/seo/templates) собрана по образцу «Настроек»:
 * карточка с вкладками, две колонки .admin-settings-col с тремя группами в каждой,
 * переменные — чипы, предпросмотр — отдельный сниппет-блок, кнопки — в шапке страницы.
 * Раньше 6 групп лежали прямыми детьми .admin-settings-grid (без gap и колонок),
 * к правой верхней применялось правило «+ .admin-settings-group» (сдвиг на 28px
 * и лишняя линия сверху), а .admin-seo-preview не имел стилей вовсе.
 */
class SeoTemplatesLayoutTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'seo.layout.admin',
            'email' => 'seo.layout.admin@example.com',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    public function test_templates_page_uses_settings_columns_and_header_actions(): void
    {
        $html = $this->actingAs($this->admin)
            ->get(route('admin.seo.templates'))
            ->assertOk()
            ->getContent();

        $xpath = $this->xpath($html);

        // Кнопки — в шапке страницы (.admin-page-actions), а не у рамки карточки.
        $actions = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " admin-page-actions ")]');
        $this->assertSame(1, $actions->length, 'Не найдена шапка страницы с действиями');
        $submit = $xpath->query('.//button[@type="submit"][@form="seo-templates-form"]', $actions->item(0));
        $this->assertSame(1, $submit->length, 'В шапке нет кнопки «Сохранить шаблоны» (form="seo-templates-form")');
        $this->assertStringContainsString('Сохранить шаблоны', $submit->item(0)->textContent);
        $this->assertStringContainsString(
            'admin-btn--primary',
            (string) $submit->item(0)->getAttribute('class')
        );
        $preview = $xpath->query(
            './/a[@href="' . route('admin.seo.templates.preview') . '"][contains(@class,"admin-btn--secondary")]',
            $actions->item(0)
        );
        $this->assertSame(1, $preview->length, 'В шапке нет ссылки «Предпросмотр»');
        $this->assertStringContainsString('Предпросмотр', $preview->item(0)->textContent);

        // Карточка с вкладками и формой.
        $card = $xpath->query('//section[contains(concat(" ", normalize-space(@class), " "), " admin-seo-card ")]');
        $this->assertSame(1, $card->length, 'Не найдена карточка .admin-seo-card');
        $this->assertSame(
            1,
            $xpath->query('.//nav[contains(@class,"admin-tabs")]', $card->item(0))->length,
            'В карточке нет вкладок SEO'
        );
        $form = $xpath->query('./form[@id="seo-templates-form"][@method="POST"]', $card->item(0));
        $this->assertSame(1, $form->length, 'В карточке нет формы #seo-templates-form');
        $this->assertSame(
            route('admin.seo.templates.update'),
            $form->item(0)->getAttribute('action')
        );

        // Сетка: ровно две колонки .admin-settings-col, в каждой по три группы.
        $grid = $xpath->query('./div[contains(concat(" ", normalize-space(@class), " "), " admin-settings-grid ")]', $form->item(0));
        $this->assertSame(1, $grid->length, 'Форма должна лежать в .admin-settings-grid');
        $this->assertSame(
            0,
            $xpath->query('./section[contains(@class,"admin-settings-group")]', $grid->item(0))->length,
            'Группы не должны быть прямыми детьми .admin-settings-grid (нужны .admin-settings-col)'
        );

        $cols = $xpath->query('./div[contains(concat(" ", normalize-space(@class), " "), " admin-settings-col ")]', $grid->item(0));
        $this->assertSame(2, $cols->length, 'Ожидаются две колонки .admin-settings-col');

        $columnTitles = [];
        $expectedTitles = [
            ['Публикации', 'Бортжурналы', 'Маршруты'],
            ['Категории', 'Профили пользователей', 'Страницы пагинации'],
        ];
        $typesByColumn = [
            ['post', 'journal', 'route'],
            ['category', 'profile', 'pagination'],
        ];

        foreach ($cols as $colIndex => $col) {
            $groups = $xpath->query('./section[contains(concat(" ", normalize-space(@class), " "), " admin-settings-group ")]', $col);
            $this->assertSame(3, $groups->length, 'В колонке должно быть три группы шаблонов');

            $titles = [];
            foreach ($groups as $groupIndex => $group) {
                $type = $typesByColumn[$colIndex][$groupIndex];

                $head = $xpath->query('./div[contains(@class,"admin-settings-group__head")]/h2[contains(@class,"admin-settings-group__title")]', $group);
                $this->assertSame(1, $head->length, 'У группы нет шапки с заголовком');
                $titles[] = trim($head->item(0)->textContent);

                // Переменные — видимая подпись «Переменные» + чипы <code> в своей обёртке.
                $varsField = $xpath->query('./div[contains(concat(" ", normalize-space(@class), " "), " admin-seo-variables ")]', $group);
                $this->assertSame(1, $varsField->length, 'Нет поля «Переменные»');
                $this->assertSame(
                    1,
                    $xpath->query('./span[contains(@class,"admin-field__label")][normalize-space()="Переменные"]', $varsField->item(0))->length,
                    'У чипов переменных нет видимой подписи «Переменные»'
                );
                $chips = $xpath->query('./div[contains(@class,"admin-seo-placeholders")]/code[contains(@class,"admin-seo-placeholder")]', $varsField->item(0));
                $this->assertGreaterThanOrEqual(4, $chips->length, 'У группы нет списка переменных-чипов');
                $this->assertStringStartsWith('{', trim($chips->item(0)->textContent));

                // Поля шаблонов.
                $titleInput = $xpath->query('.//input[@name="title_template[' . $type . ']"][contains(@class,"admin-input")]', $group);
                $this->assertSame(1, $titleInput->length, 'Нет поля title_template[' . $type . ']');
                $description = $xpath->query('.//textarea[@name="description_template[' . $type . ']"][contains(@class,"admin-textarea")]', $group);
                $this->assertSame(1, $description->length, 'Нет поля description_template[' . $type . ']');

                // Предпросмотр — отдельный блок со строками title/description.
                $previewBox = $xpath->query('./div[contains(@class,"admin-field")]/div[contains(concat(" ", normalize-space(@class), " "), " admin-seo-preview ")]', $group);
                $this->assertSame(1, $previewBox->length, 'Нет блока предпросмотра');
                $this->assertSame(
                    1,
                    $xpath->query('./strong[contains(@class,"admin-seo-preview__title")]', $previewBox->item(0))->length,
                    'В предпросмотре нет строки Title'
                );
                $this->assertSame(
                    1,
                    $xpath->query('./span[contains(@class,"admin-seo-preview__description")]', $previewBox->item(0))->length,
                    'В предпросмотре нет строки Description'
                );
            }
            $columnTitles[] = $titles;
        }

        $this->assertSame($expectedTitles, $columnTitles);
    }

    public function test_sidebar_marks_seo_section_active_on_templates_tab(): void
    {
        $html = $this->actingAs($this->admin)
            ->get(route('admin.seo.templates'))
            ->assertOk()
            ->getContent();

        $xpath = $this->xpath($html);
        $active = $xpath->query(
            '//a[contains(concat(" ", normalize-space(@class), " "), " admin-nav__link ")
                and contains(concat(" ", normalize-space(@class), " "), " is-active ")]'
        );
        $labels = [];
        foreach ($active as $link) {
            $labels[] = trim(preg_replace('/\s+/u', ' ', $link->textContent));
        }

        $this->assertContains('SEO', $labels, 'На /admin/seo/templates пункт меню «SEO» должен быть активным');
    }

    public function test_unknown_placeholder_error_is_shown_on_the_page(): void
    {
        $payload = [
            'title_template' => [
                'post' => '{unknown_placeholder}',
                'journal' => '{post_title}',
                'route' => '{post_title}',
                'category' => '{category_display}',
                'profile' => '{base_title}',
                'pagination' => '{base_title}',
            ],
            'description_template' => [
                'post' => '{post_description}',
                'journal' => '{post_description}',
                'route' => '{post_description}',
                'category' => '{category_display}',
                'profile' => '{base_description}',
                'pagination' => '{base_description}',
            ],
        ];

        $this->actingAs($this->admin)
            ->from(route('admin.seo.templates'))
            ->post(route('admin.seo.templates.update'), $payload)
            ->assertSessionHasErrors('title_template.post');

        $html = $this->actingAs($this->admin)
            ->get(route('admin.seo.templates'))
            ->assertOk()
            ->getContent();

        $xpath = $this->xpath($html);
        $alerts = $xpath->query('//*[@role="alert"][contains(@class,"admin-flash--error")]');
        $this->assertSame(1, $alerts->length, 'Нет сводки ошибок валидации над формой');
        $this->assertStringContainsString('Неизвестная переменная', $alerts->item(0)->textContent);
        $this->assertSame(
            1,
            $xpath->query('//input[@name="title_template[post]"][@aria-invalid="true"]')->length,
            'Невалидное поле title_template[post] не помечено aria-invalid'
        );
    }

    public function test_templates_scss_defines_preview_and_placeholder_styles(): void
    {
        $sass = (string) file_get_contents(dirname(__DIR__, 3) . '/resources/assets/sass/_admin-settings.scss');

        $this->assertStringContainsString('.admin-seo-preview', $sass);
        $this->assertMatchesRegularExpression('/\.admin-seo-preview\s*\{[^}]*flex-direction:\s*column/s', $sass);
        $this->assertStringContainsString('var(--admin-bg)', $sass);
        $this->assertStringContainsString('.admin-seo-placeholder', $sass);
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
