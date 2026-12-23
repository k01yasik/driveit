<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Карточки форм пользователя (/admin/users/create и /admin/users/{username}/edit)
 * собраны по тому же образцу, что карточка формы категории: шапка с иконкой в кружке,
 * поля в сетке с отступами 24px, подвал с кнопками. Иначе содержимое прилипает
 * к рамке .admin-card (своих padding у неё нет), а второе поле в .admin-row-2
 * съезжает вниз на 18px из-за .admin-field + .admin-field { margin-top: 18px }.
 */
class UserFormLayoutTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $target;

    protected function setUp(): void
    {
        parent::setUp();
        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'layout.admin',
            'email' => 'layout.admin@example.com',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
        Role::findOrCreate('moderator', 'web');
        Role::findOrCreate('user', 'web');

        $this->target = User::factory()->create([
            'username' => 'layout.target',
            'email' => 'layout.target@example.com',
            'email_verified_at' => now(),
        ]);
    }

    public function test_edit_user_card_uses_standard_form_layout(): void
    {
        $html = $this->actingAs($this->admin)
            ->get(route('admin.user.edit', ['username' => $this->target->username]))
            ->assertOk()
            ->getContent();

        $xpath = $this->xpath($html);

        $card = $xpath->query('//section[contains(concat(" ", normalize-space(@class), " "), " admin-user-form ")]');
        $this->assertSame(1, $card->length, 'Не найдена карточка формы пользователя');
        $this->assertContains(
            'admin-card',
            preg_split('/\s+/', (string) $card->item(0)->getAttribute('class')),
            'Карточка формы пользователя должна быть .admin-card'
        );

        $form = $xpath->query('./form[@method="POST"][contains(@class,"admin-form")]', $card->item(0));
        $this->assertSame(1, $form->length, 'В карточке не найдена основная POST-форма');

        // Шапка карточки: иконка в кружке + логин как заголовок.
        $head = $xpath->query('./div[contains(@class,"admin-user-form__head")]', $form->item(0));
        $this->assertSame(1, $head->length, 'Не найдена шапка карточки');
        $this->assertSame(
            1,
            $xpath->query('.//span[contains(@class,"admin-user-form__badge")]//svg[@data-icon="pencil"]', $head->item(0))->length,
            'В шапке карточки нет иконки pencil в кружке'
        );
        $this->assertSame('layout.target', trim($xpath->query('.//h2', $head->item(0))->item(0)->textContent));

        // Сетка: два ряда по два поля.
        $grid = $xpath->query('./div[contains(@class,"admin-user-form__grid")]', $form->item(0));
        $this->assertSame(1, $grid->length, 'Не найдена сетка полей');
        $rows = $xpath->query('./div[contains(@class,"admin-row-2")]', $grid->item(0));
        $this->assertSame(2, $rows->length, 'Ожидаются два двухколоночных ряда');
        $rowLabels = [];
        foreach ($rows as $row) {
            $fields = $xpath->query('./div[contains(concat(" ", normalize-space(@class), " "), " admin-field ")]', $row);
            $this->assertSame(2, $fields->length, 'В ряду должно быть ровно два поля');
            $labels = [];
            foreach ($fields as $field) {
                $labels[] = trim($xpath->query('.//label', $field)->item(0)->textContent);
            }
            $rowLabels[] = $labels;
        }
        $this->assertSame([['Логин', 'Email'], ['Роль', 'Новый пароль (необязательно)']], $rowLabels);

        // Чекбоксы — стилизованные .admin-check в .admin-check-label, а не нативные.
        $checks = $xpath->query('.//input[contains(@class,"admin-check")][@name="email_verified"]', $grid->item(0));
        $this->assertSame(1, $checks->length, 'Чекбокс «Почта подтверждена» должен быть .admin-check');
        $this->assertSame(
            1,
            $xpath->query('.//label[contains(@class,"admin-check-label")][.//input[@name="email_verified"]]', $grid->item(0))->length,
            'Чекбокс «Почта подтверждена» должен лежать в .admin-check-label'
        );

        // Подвал: «Сохранить» + ссылка «К списку».
        $footer = $xpath->query('./div[contains(@class,"admin-user-form__footer")]', $form->item(0));
        $this->assertSame(1, $footer->length, 'Не найден подвал карточки');
        $submit = $xpath->query('.//button[@type="submit"]', $footer->item(0));
        $this->assertSame(1, $submit->length, 'В подвале нет кнопки отправки');
        $this->assertStringContainsString('Сохранить', $submit->item(0)->textContent);
        $this->assertSame(
            1,
            $xpath->query('.//a[@href="' . route('admin.users') . '"]', $footer->item(0))->length,
            'В подвале нет ссылки «К списку»'
        );

        // Секции «Действия», «Активные сеансы», «История действий» — внутри той же карточки,
        // но ВНЕ основной формы (у них свои POST-формы, вложенные формы недопустимы).
        $sections = $xpath->query('./div[contains(@class,"admin-user-form__section")]', $card->item(0));
        $this->assertSame(3, $sections->length, 'Ожидаются три секции карточки');
        $titles = [];
        foreach ($sections as $section) {
            $titles[] = trim($xpath->query('./h2', $section)->item(0)->textContent);
        }
        $this->assertSame(['Действия', 'Активные сеансы', 'История действий'], $titles);
        $this->assertSame(
            0,
            $xpath->query('.//form', $form->item(0))->length,
            'Вложенных форм внутри основной формы быть не должно'
        );
        $this->assertSame(
            0,
            $xpath->query('.//main//form[@method="POST"][@action="' . route('admin.user.destroy', ['username' => $this->target->username]) . '"]', $form->item(0))->length,
            'Форма удаления не должна лежать внутри основной формы'
        );
    }

    public function test_create_user_card_uses_standard_form_layout(): void
    {
        $html = $this->actingAs($this->admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->getContent();

        $xpath = $this->xpath($html);

        $card = $xpath->query('//section[contains(concat(" ", normalize-space(@class), " "), " admin-user-form ")]');
        $this->assertSame(1, $card->length, 'Не найдена карточка формы пользователя');
        $form = $xpath->query('./form[@method="POST"][contains(@class,"admin-form")]', $card->item(0));
        $this->assertSame(1, $form->length, 'В карточке не найдена POST-форма');

        $head = $xpath->query('./div[contains(@class,"admin-user-form__head")]', $form->item(0));
        $this->assertSame(1, $head->length, 'Не найдена шапка карточки');
        $this->assertSame(
            1,
            $xpath->query('.//span[contains(@class,"admin-user-form__badge")]//svg[@data-icon="user-plus"]', $head->item(0))->length,
            'В шапке карточки создания нет иконки user-plus в кружке'
        );
        $this->assertSame('Новый пользователь', trim($xpath->query('.//h2', $head->item(0))->item(0)->textContent));

        $grid = $xpath->query('./div[contains(@class,"admin-user-form__grid")]', $form->item(0));
        $this->assertSame(1, $grid->length, 'Не найдена сетка полей');
        $rows = $xpath->query('./div[contains(@class,"admin-row-2")]', $grid->item(0));
        $this->assertSame(2, $rows->length, 'Ожидаются два двухколоночных ряда');
        $rowLabels = [];
        foreach ($rows as $row) {
            $fields = $xpath->query('./div[contains(concat(" ", normalize-space(@class), " "), " admin-field ")]', $row);
            $this->assertSame(2, $fields->length, 'В ряду должно быть ровно два поля');
            $labels = [];
            foreach ($fields as $field) {
                $labels[] = trim($xpath->query('.//label', $field)->item(0)->textContent);
            }
            $rowLabels[] = $labels;
        }
        $this->assertSame([['Логин', 'Email'], ['Пароль', 'Роль']], $rowLabels);
        $this->assertSame(
            1,
            $xpath->query('.//label[contains(@class,"admin-check-label")][.//input[contains(@class,"admin-check")][@name="email_verified"]]', $grid->item(0))->length,
            'Чекбокс «Подтвердить почту» должен быть .admin-check внутри .admin-check-label'
        );

        $footer = $xpath->query('./div[contains(@class,"admin-user-form__footer")]', $form->item(0));
        $this->assertSame(1, $footer->length, 'Не найден подвал карточки');
        $submit = $xpath->query('.//button[@type="submit"]', $footer->item(0));
        $this->assertSame(1, $submit->length, 'В подвале нет кнопки отправки');
        $this->assertStringContainsString('Создать пользователя', $submit->item(0)->textContent);
        $this->assertSame(
            1,
            $xpath->query('.//a[@href="' . route('admin.users') . '"]', $footer->item(0))->length,
            'В подвале нет ссылки «Отмена»'
        );
    }

    public function test_user_form_scss_follows_card_padding_standard(): void
    {
        $sass = (string) file_get_contents(resource_path('assets/sass/_admin-moderation.scss'));

        $this->assertMatchesRegularExpression('/\.admin-user-form\s*\{.*?&__head\s*\{[^}]*padding:\s*20px 24px 16px;/s', $sass);
        $this->assertMatchesRegularExpression('/&__head\s*\{[^}]*border-bottom:\s*1px solid var\(--admin-border\);/s', $sass);
        $this->assertMatchesRegularExpression('/&__grid\s*\{[^}]*padding:\s*0 24px 20px;/s', $sass);
        $this->assertMatchesRegularExpression('/&__grid\s*\{[^}]*\.admin-row-2\s*\{[^}]*gap:\s*24px;[^}]*\}/s', $sass);
        $this->assertMatchesRegularExpression('/\.admin-user-form\s*\{.*?\.admin-field\s*\+\s*\.admin-field\s*\{[^}]*margin-top:\s*0;/s', $sass);
        $this->assertMatchesRegularExpression('/&__footer\s*\{[^}]*padding:\s*16px 24px;[^}]*\}/s', $sass);
        $this->assertMatchesRegularExpression('/&__footer\s*\{[^}]*border-top:\s*1px solid var\(--admin-border\);/s', $sass);
        $this->assertMatchesRegularExpression('/&__section\s*\{[^}]*padding:\s*24px;[^}]*\}/s', $sass);
        $this->assertMatchesRegularExpression('/&__section\s*\{[^}]*border-top:\s*1px solid var\(--admin-border\);/s', $sass);
    }

    private function xpath(string $html): \DOMXPath
    {
        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        return new \DOMXPath($document);
    }
}
