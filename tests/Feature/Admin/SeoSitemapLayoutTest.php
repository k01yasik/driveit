<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Страница «SEO · Карта сайта» (/admin/seo/sitemap) собрана по образцу «Настроек»:
 * карточка с вкладками, две .admin-settings-col (padding 28/32, разделитель) по одной
 * .admin-settings-group, кнопки обеих форм — в шапке страницы.
 * Раньше контент лежал в .admin-grid--split без padding у карточки, а правая группа
 * ловила «+ .admin-settings-group» (сдвиг на 28px и лишняя линия сверху).
 */
class SeoSitemapLayoutTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'seo.sitemap.admin',
            'email' => 'seo.sitemap.admin@example.com',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    public function test_sitemap_page_uses_settings_columns_and_header_actions(): void
    {
        $html = $this->actingAs($this->admin)
            ->get(route('admin.seo.sitemap'))
            ->assertOk()
            ->getContent();

        $xpath = $this->xpath($html);

        // Заголовок страницы ровно один.
        $h1 = $xpath->query('//h1');
        $this->assertSame(1, $h1->length, 'На странице должен быть ровно один h1');
        $this->assertSame('SEO · Карта сайта', trim($h1->item(0)->textContent));

        // Кнопки — в шапке страницы и привязаны к своим формам через form="…".
        $actions = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " admin-page-actions ")]');
        $this->assertSame(1, $actions->length, 'Не найдена шапка страницы с действиями');
        $check = $xpath->query('.//button[@type="submit"][@form="seo-sitemap-check-form"][contains(@class,"admin-btn--secondary")]', $actions->item(0));
        $this->assertSame(1, $check->length, 'В шапке нет кнопки «Проверить доступность» (form="seo-sitemap-check-form")');
        $this->assertStringContainsString('Проверить доступность', $check->item(0)->textContent);
        $this->assertSame(1, $xpath->query('.//svg[@data-icon="scan"]', $check->item(0))->length);
        $save = $xpath->query('.//button[@type="submit"][@form="seo-sitemap-form"][contains(@class,"admin-btn--primary")]', $actions->item(0));
        $this->assertSame(1, $save->length, 'В шапке нет кнопки «Сохранить состав» (form="seo-sitemap-form")');
        $this->assertStringContainsString('Сохранить состав', $save->item(0)->textContent);

        // Карточка с вкладками; вложенных кнопок отправки внутри неё больше нет.
        $card = $xpath->query('//section[contains(concat(" ", normalize-space(@class), " "), " admin-seo-card ")]');
        $this->assertSame(1, $card->length, 'Не найдена карточка .admin-seo-card');
        $this->assertSame(1, $xpath->query('.//nav[contains(@class,"admin-tabs")]', $card->item(0))->length, 'В карточке нет вкладок SEO');
        $this->assertSame(0, $xpath->query('.//button[@type="submit"]', $card->item(0))->length, 'Кнопки отправки должны быть в шапке, а не в карточке');
        $this->assertSame(0, $xpath->query('.//div[contains(@class,"admin-grid--split")]', $card->item(0))->length, 'Вёрстка не должна использовать .admin-grid--split');

        // Сетка: две колонки .admin-settings-col, в каждой ровно по одной группе.
        $grid = $xpath->query('./div[contains(concat(" ", normalize-space(@class), " "), " admin-settings-grid ")]', $card->item(0));
        $this->assertSame(1, $grid->length, 'В карточке нет .admin-settings-grid');
        $this->assertSame(
            0,
            $xpath->query('./section[contains(@class,"admin-settings-group")]', $grid->item(0))->length,
            'Группы не должны быть прямыми детьми .admin-settings-grid'
        );
        $cols = $xpath->query('./div[contains(concat(" ", normalize-space(@class), " "), " admin-settings-col ")]', $grid->item(0));
        $this->assertSame(2, $cols->length, 'Ожидаются две колонки .admin-settings-col');

        $titles = [];
        foreach ($cols as $col) {
            $groups = $xpath->query('./section[contains(concat(" ", normalize-space(@class), " "), " admin-settings-group ")]', $col);
            $this->assertSame(1, $groups->length, 'В каждой колонке должна быть одна группа');
            $head = $xpath->query('./div[contains(@class,"admin-settings-group__head")]/h2[contains(@class,"admin-settings-group__title")]', $groups->item(0));
            $this->assertSame(1, $head->length, 'У группы нет шапки с заголовком');
            $titles[] = trim($head->item(0)->textContent);
        }
        $this->assertSame(['Состав карты сайта', 'Проверка'], $titles);

        // Левая колонка: форма состава с тремя переключателями.
        $form = $xpath->query('//form[@id="seo-sitemap-form"][@method="POST"]');
        $this->assertSame(1, $form->length, 'Нет формы #seo-sitemap-form');
        $this->assertSame(route('admin.seo.sitemap.update'), $form->item(0)->getAttribute('action'));
        foreach (['seo_sitemap_posts', 'seo_sitemap_categories', 'seo_sitemap_static'] as $name) {
            $this->assertSame(1, $xpath->query('.//input[@name="' . $name . '"]', $form->item(0))->length, 'Нет переключателя ' . $name);
        }
        $this->assertSame(3, $xpath->query('.//div[contains(concat(" ", normalize-space(@class), " "), " admin-switch-row ")]', $form->item(0))->length, 'Ожидаются три строки переключателей');

        // Правая колонка: форма проверки и список ключ-значение.
        $checkForm = $xpath->query('//form[@id="seo-sitemap-check-form"][@method="POST"]');
        $this->assertSame(1, $checkForm->length, 'Нет формы #seo-sitemap-check-form');
        $this->assertSame(route('admin.seo.sitemap.check'), $checkForm->item(0)->getAttribute('action'));
        $this->assertSame(1, $xpath->query('.//dl[contains(@class,"admin-kv")]', $checkForm->item(0))->length, 'В форме проверки нет .admin-kv');
        $this->assertSame(3, $xpath->query('.//div[contains(@class,"admin-kv__row")]', $checkForm->item(0))->length, 'В .admin-kv должно быть три строки');
    }

    public function test_sitemap_scss_widens_kv_labels_within_seo_card(): void
    {
        $sass = (string) file_get_contents(dirname(__DIR__, 3) . '/resources/assets/sass/_admin-settings.scss');

        $this->assertMatchesRegularExpression(
            '/\.admin-seo-card\s*(?:\.admin-kv__row|\{\s*\.admin-kv__row)\s*\{[^}]*grid-template-columns:\s*200px/s',
            $sass,
            'В _admin-settings.scss нет локального расширения колонки подписей .admin-kv__row до 200px'
        );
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
