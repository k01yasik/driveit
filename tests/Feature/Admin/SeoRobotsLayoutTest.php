<?php

namespace Tests\Feature\Admin;

use App\RobotsHistory;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Страница «SEO · robots.txt» (/admin/seo/robots) собрана по образцу «Настроек»:
 * карточка с вкладками, две .admin-settings-col (padding 28/32, разделитель)
 * по одной .admin-settings-group, кнопки обеих форм — в шапке страницы, редактор —
 * моноширинный .admin-seo-code, ошибки валидации видны над сеткой.
 * Раньше контент лежал в .admin-grid--split без padding у карточки, правая группа
 * ловила «+ .admin-settings-group» (сдвиг на 28px и лишняя линия сверху), а ошибки
 * валидации не выводились вовсе.
 */
class SeoRobotsLayoutTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private string $originalRobots;

    protected function setUp(): void
    {
        parent::setUp();
        (new \SeoTableSeeder())->run();
        $this->originalRobots = is_file(public_path('robots.txt')) ? (string) file_get_contents(public_path('robots.txt')) : '';

        $this->admin = User::factory()->create([
            'username' => 'seo.robots.admin',
            'email' => 'seo.robots.admin@example.com',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    protected function tearDown(): void
    {
        if ($this->originalRobots !== '') {
            @file_put_contents(public_path('robots.txt'), $this->originalRobots);
        }
        parent::tearDown();
    }

    public function test_robots_page_uses_settings_columns_and_header_actions(): void
    {
        $html = $this->actingAs($this->admin)
            ->get(route('admin.seo.robots'))
            ->assertOk()
            ->getContent();

        $xpath = $this->xpath($html);

        // Заголовок страницы ровно один.
        $h1 = $xpath->query('//h1');
        $this->assertSame(1, $h1->length, 'На странице должен быть ровно один h1');
        $this->assertSame('SEO · robots.txt', trim($h1->item(0)->textContent));

        // Кнопки — в шапке страницы.
        $actions = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " admin-page-actions ")]');
        $this->assertSame(1, $actions->length, 'Не найдена шапка страницы с действиями');
        $save = $xpath->query('.//button[@type="submit"][@form="seo-robots-form"][contains(@class,"admin-btn--primary")]', $actions->item(0));
        $this->assertSame(1, $save->length, 'В шапке нет кнопки «Сохранить robots.txt» (form="seo-robots-form")');
        $this->assertStringContainsString('Сохранить robots.txt', $save->item(0)->textContent);
        $this->assertSame(1, $xpath->query('.//svg[@data-icon="check"]', $save->item(0))->length);
        $open = $xpath->query(
            './/a[contains(@class,"admin-btn--secondary")][@href="' . url('robots.txt') . '"][@target="_blank"]',
            $actions->item(0)
        );
        $this->assertSame(1, $open->length, 'В шапке нет ссылки «Открыть robots.txt»');
        $this->assertStringContainsString('Открыть robots.txt', $open->item(0)->textContent);
        $this->assertSame(1, $xpath->query('.//svg[@data-icon="external"]', $open->item(0))->length);

        // Карточка с вкладками и сеткой настроек.
        $card = $xpath->query('//section[contains(concat(" ", normalize-space(@class), " "), " admin-seo-card ")]');
        $this->assertSame(1, $card->length, 'Не найдена карточка .admin-seo-card');
        $this->assertSame(1, $xpath->query('.//nav[contains(@class,"admin-tabs")]', $card->item(0))->length, 'В карточке нет вкладок SEO');
        $this->assertSame(0, $xpath->query('.//div[contains(@class,"admin-grid--split")]', $card->item(0))->length, 'Вёрстка не должна использовать .admin-grid--split');
        $this->assertSame(
            0,
            $xpath->query('.//button[@type="submit"][@form="seo-robots-form"]', $card->item(0))->length,
            'Кнопка сохранения должна быть в шапке, а не в карточке'
        );
        $this->assertSame(
            0,
            $xpath->query('.//div[contains(@class,"admin-settings-actions")]', $card->item(0))->length,
            'Старая обёртка .admin-settings-actions больше не нужна'
        );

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
        $this->assertSame(['Содержимое robots.txt', 'История изменений'], $titles);

        // Левая колонка: форма редактирования с моноширинным textarea.
        $form = $xpath->query('//form[@id="seo-robots-form"][@method="POST"]');
        $this->assertSame(1, $form->length, 'Нет формы #seo-robots-form');
        $this->assertSame(route('admin.seo.robots.update'), $form->item(0)->getAttribute('action'));
        $textarea = $xpath->query('.//textarea[@id="robots-content"][@name="content"][@required]', $form->item(0));
        $this->assertSame(1, $textarea->length, 'Нет textarea#robots-content[name=content][required]');
        $classes = preg_split('/\s+/', (string) $textarea->item(0)->getAttribute('class'));
        $this->assertContains('admin-textarea', $classes);
        $this->assertContains('admin-seo-code', $classes, 'Редактор robots.txt должен иметь класс .admin-seo-code');

        // Правая колонка: пустое состояние истории.
        $this->assertStringContainsString('Изменений пока не было', $html);
    }

    public function test_robots_history_items_render_with_restore_form(): void
    {
        $entry = RobotsHistory::create([
            'user_id' => $this->admin->id,
            'content' => "User-agent: *\nDisallow: /admin",
        ]);

        $html = $this->actingAs($this->admin)
            ->get(route('admin.seo.robots'))
            ->assertOk()
            ->getContent();

        $xpath = $this->xpath($html);
        $items = $xpath->query('//ul[contains(@class,"admin-history")]/li[contains(@class,"admin-history__item")]');
        $this->assertSame(1, $items->length, 'История должна выводиться списком .admin-history');
        $this->assertStringContainsString('#' . $entry->id, $items->item(0)->textContent);
        $restore = $xpath->query(
            './/form[@method="POST"][@action="' . route('admin.seo.robots.restore', ['id' => $entry->id]) . '"]//button[@type="submit"]',
            $items->item(0)
        );
        $this->assertSame(1, $restore->length, 'У записи истории нет кнопки «Восстановить»');
        $this->assertStringContainsString('Восстановить', $restore->item(0)->textContent);
    }

    public function test_invalid_robots_content_error_is_shown_on_the_page(): void
    {
        $payload = "User-agent: *\n<script>alert(1)</script>";

        $this->actingAs($this->admin)
            ->from(route('admin.seo.robots'))
            ->post(route('admin.seo.robots.update'), ['content' => $payload])
            ->assertSessionHasErrors('content');

        $html = $this->actingAs($this->admin)
            ->get(route('admin.seo.robots'))
            ->assertOk()
            ->getContent();

        $xpath = $this->xpath($html);
        $alerts = $xpath->query('//*[@role="alert"][contains(@class,"admin-flash--error")]');
        $this->assertSame(1, $alerts->length, 'Нет сводки ошибок валидации над формой');
        $this->assertStringContainsString('Некорректная строка', $alerts->item(0)->textContent);
        $this->assertSame(
            1,
            $xpath->query('//textarea[@id="robots-content"][@aria-invalid="true"]')->length,
            'Невалидное поле content не помечено aria-invalid'
        );
        $this->assertStringContainsString('&lt;script&gt;', $html, 'Введённое значение должно сохраняться в textarea после ошибки');
    }

    public function test_robots_scss_defines_monospace_code_textarea(): void
    {
        $sass = (string) file_get_contents(dirname(__DIR__, 3) . '/resources/assets/sass/_admin-settings.scss');

        $this->assertMatchesRegularExpression(
            '/\.admin-seo-code\s*\{[^}]*font-family:[^;]*monospace/s',
            $sass,
            'В _admin-settings.scss нет моноширинного стиля .admin-seo-code'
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
