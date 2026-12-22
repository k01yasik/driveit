<?php

namespace Tests\Feature\Admin;

use App\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'username' => 'm.orlov',
            'email' => 'orlov@example.com',
            'email_verified_at' => now(),
        ]);
        DB::table('profiles')->insert([
            'user_id' => $this->admin->id,
            'avatar' => '/avatar.png',
            'public' => true,
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    public function test_all_settings_tabs_render_common_shell_with_single_active_tab_and_settings_menu(): void
    {
        $tabs = [
            'admin.settings' => 'Общие',
            'admin.settings.publications' => 'Публикации',
            'admin.settings.moderation' => 'Модерация',
            'admin.settings.notifications' => 'Уведомления',
            'admin.settings.security' => 'Безопасность',
            'admin.settings.integrations' => 'Интеграции',
        ];

        foreach ($tabs as $route => $label) {
            $response = $this->actingAs($this->admin)->get(route($route));
            $response->assertOk()
                ->assertSee('Настройки')
                ->assertSee('Отмена')
                ->assertSee('Сохранить изменения')
                ->assertSee('admin-btn--secondary', false)
                ->assertSee('admin-btn--primary', false)
                ->assertSee('type="button"', false)
                ->assertSee('admin-tabs', false);

            $html = $response->getContent();
            $xpath = $this->xpath($html);

            $activeTabs = $xpath->query("//nav[contains(@class,'admin-tabs')]//a[contains(@class,'is-active')]");
            $this->assertSame(1, $activeTabs->length, "Вкладка настроек должна быть одна для {$route}");
            $activeTab = $activeTabs->item(0);
            $this->assertSame($label, trim($activeTab->textContent));
            $this->assertSame(route($route), $activeTab->getAttribute('href'));

            $activeNav = $xpath->query("//aside[contains(@class,'admin-sidebar')]//a[contains(@class,'is-active')]");
            $this->assertSame(1, $activeNav->length, "Пункт меню должен быть один для {$route}");
            $navLink = $activeNav->item(0);
            $this->assertSame('Настройки', trim($xpath->query(".//span[contains(@class,'admin-nav__label')]", $navLink)->item(0)->textContent));
            $this->assertSame(route('admin.settings'), $navLink->getAttribute('href'));
        }
    }

    public function test_publications_tab_does_not_activate_publications_menu_item(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.settings.publications'))->assertOk();
        $xpath = $this->xpath($response->getContent());

        $activeNav = $xpath->query("//aside[contains(@class,'admin-sidebar')]//a[contains(@class,'is-active')]");
        $this->assertSame(1, $activeNav->length);
        $navLabel = trim($xpath->query(".//span[contains(@class,'admin-nav__label')]", $activeNav->item(0))->item(0)->textContent);
        $this->assertSame('Настройки', $navLabel);
        $this->assertNotSame('Публикации', $navLabel);

        // Ссылка на раздел «Публикации» в меню не должна быть активной.
        $postsNav = $xpath->query("//aside[contains(@class,'admin-sidebar')]//a[contains(@class,'admin-nav__link')][.//span[contains(@class,'admin-nav__label') and normalize-space(.)='Публикации']]");
        $this->assertSame(1, $postsNav->length);
        $this->assertStringNotContainsString('is-active', $postsNav->item(0)->getAttribute('class'));
    }

    public function test_general_tab_renders_four_groups_and_fields(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.settings'))->assertOk();
        $response->assertSee('Основные данные')
            ->assertSee('Язык и время')
            ->assertSee('Оформление')
            ->assertSee('Регистрация и доступ')
            ->assertSee('Название сайта')
            ->assertSee('Описание сайта')
            ->assertSee('Адрес сайта')
            ->assertSee('Почта для связи')
            ->assertSee('value="DriveIt"', false)
            ->assertSee('Сообщество автомобилистов. Бортжурналы, маршруты и советы водителей.')
            ->assertSee('value="https://driveit.site"', false)
            ->assertSee('value="info@driveit.site"', false)
            ->assertSee('Язык сайта')
            ->assertSee('Часовой пояс')
            ->assertSee('Русский')
            ->assertSee('Москва (UTC+3)')
            ->assertSee('Логотип сайта')
            ->assertSee('images/rd/navigation/driveit-logo.webp', false)
            ->assertSee('Заменить логотип')
            ->assertSee('SVG, PNG до 2 МБ')
            ->assertSee('Иконка сайта')
            ->assertSee('favicon-32x32.png', false)
            ->assertSee('Разрешить регистрацию')
            ->assertSee('Подтверждение почты')
            ->assertSee('Режим обслуживания')
            ->assertSee('aria-label="Изменить иконку сайта"', false);

        $html = $response->getContent();
        $this->assertSwitchState($html, 'settings_registration', true);
        $this->assertSwitchState($html, 'settings_email_verification', true);
        $this->assertSwitchState($html, 'settings_maintenance', false);
    }

    public function test_publications_tab_renders_groups_and_values(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.settings.publications'))->assertOk();
        $response->assertSee('Права авторов')
            ->assertSee('Планирование')
            ->assertSee('Требования к записи')
            ->assertSee('Изображения')
            ->assertSee('Кто может публиковать')
            ->assertSee('Участники с подтверждённой почтой')
            ->assertSee('Редактировать свои записи')
            ->assertSee('Снимать свои записи с публикации')
            ->assertSee('Отложенная публикация')
            ->assertSee('Автор выбирает дату и время выхода записи.')
            ->assertSee('Публиковать по умолчанию')
            ->assertSee('Сразу')
            ->assertSee('Максимальная длина заголовка')
            ->assertSee('Минимальная длина текста')
            ->assertSee('value="120"', false)
            ->assertSee('value="100"', false)
            ->assertSee('символов')
            ->assertSee('Обязательная обложка')
            ->assertSee('Фото в записи')
            ->assertSee('value="20"', false)
            ->assertSee('Размер файла')
            ->assertSee('value="10"', false)
            ->assertSee('Допустимые форматы')
            ->assertSee('JPEG')
            ->assertSee('PNG')
            ->assertSee('WebP')
            ->assertSee('Сжимать при загрузке')
            ->assertSee('Уменьшает размер файлов.');

        $html = $response->getContent();
        $this->assertSwitchState($html, 'publications_edit_own', true);
        $this->assertSwitchState($html, 'publications_unpublish_own', true);
        $this->assertSwitchState($html, 'publications_scheduled', true);
        $this->assertSwitchState($html, 'publications_cover_required', false);
        $this->assertSwitchState($html, 'publications_compress', true);

        foreach (['jpeg', 'png', 'webp'] as $format) {
            $this->assertMatchesRegularExpression('/<input[^>]*type="checkbox"[^>]*value="' . $format . '"[^>]*checked/', $html);
        }
    }

    public function test_moderation_tab_renders_groups_switches_and_chips(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.settings.moderation'))->assertOk();
        $response->assertSee('Публикации')
            ->assertSee('Защита от спама')
            ->assertSee('Комментарии')
            ->assertSee('Жалобы')
            ->assertSee('Какие записи проверять')
            ->assertSee('Первую запись каждого автора')
            ->assertSee('Проверять повторно после правок')
            ->assertSee('Сообщать автору причину отказа')
            ->assertSee('Блокировать повторные сообщения')
            ->assertSee('Интервал между комментариями')
            ->assertSee('value="30"', false)
            ->assertSee('секунд')
            ->assertSee('Стоп-слова')
            ->assertSee('казино')
            ->assertSee('быстрый заработок')
            ->assertSee('Совпадения отправляются на проверку.')
            ->assertSee('Какие комментарии проверять')
            ->assertSee('Первые 3 комментария участника')
            ->assertSee('Проверять комментарии со ссылками')
            ->assertSee('Проверять после редактирования')
            ->assertSee('Принимать жалобы от участников')
            ->assertSee('Действие при поступлении жалоб')
            ->assertSee('Отправить на проверку')
            ->assertSee('Порог срабатывания')
            ->assertSee('value="3"', false)
            ->assertSee('жалобы')
            ->assertSee('Учитываются жалобы от разных участников.')
            ->assertSee('aria-label="Удалить слово «казино»"', false)
            ->assertSee('aria-label="Удалить слово «быстрый заработок»"', false);

        $html = $response->getContent();
        $this->assertSwitchState($html, 'moderation_recheck_posts', true);
        $this->assertSwitchState($html, 'moderation_reject_reason', true);
        $this->assertSwitchState($html, 'moderation_block_repeats', true);
        $this->assertSwitchState($html, 'moderation_check_links', true);
        $this->assertSwitchState($html, 'moderation_recheck_comments', true);
        $this->assertSwitchState($html, 'moderation_accept_reports', true);
    }

    public function test_notifications_tab_renders_matrices_and_sender_groups(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.settings.notifications'))->assertOk();
        $response->assertSee('Для участников')
            ->assertSee('Для модераторов')
            ->assertSee('Комментарий к записи')
            ->assertSee('Ответ на комментарий')
            ->assertSee('Упоминание в записи')
            ->assertSee('Новый подписчик')
            ->assertSee('Новая жалоба')
            ->assertSee('Запись на проверке')
            ->assertSee('Комментарий на проверке')
            ->assertSee('Подозрение на спам')
            ->assertSee('Письма участникам')
            ->assertSee('Частота отправки')
            ->assertSee('Ежедневная сводка')
            ->assertSee('Время отправки')
            ->assertSee('value="09:00"', false)
            ->assertSee('Часовой пояс')
            ->assertSee('Москва (UTC+3)')
            ->assertSee('Разрешить менять настройки')
            ->assertSee('Участники смогут выбрать каналы в профиле.')
            ->assertSee('Отправитель')
            ->assertSee('Имя отправителя')
            ->assertSee('value="DriveIt"', false)
            ->assertSee('Адрес отправителя')
            ->assertSee('value="no-reply@driveit.site"', false)
            ->assertSee('Отправить тестовое письмо');

        $html = $response->getContent();
        $xpath = $this->xpath($html);

        $tables = $xpath->query("//table[contains(@class,'admin-matrix')]");
        $this->assertSame(2, $tables->length);
        foreach ($tables as $table) {
            $headings = [];
            foreach ($xpath->query('.//thead//th', $table) as $th) {
                $headings[] = trim($th->textContent);
            }
            $this->assertSame(['Событие', 'На сайте', 'По почте'], $headings);
        }

        $checkboxes = $xpath->query("//table[contains(@class,'admin-matrix')]//input[contains(@class,'admin-check')]");
        $this->assertSame(16, $checkboxes->length);
        $checked = 0;
        foreach ($checkboxes as $checkbox) {
            if ($checkbox->hasAttribute('checked')) {
                $checked++;
            }
        }
        $this->assertSame(12, $checked);

        // «Упоминание в записи»: на сайте включено, по почте выключено.
        $mentionRow = $xpath->query("//table[contains(@class,'admin-matrix')]//tbody/tr[.//td[contains(normalize-space(.),'Упоминание в записи')]]")->item(0);
        $this->assertNotNull($mentionRow);
        $mentionChecks = $xpath->query('.//input[contains(@class,"admin-check")]', $mentionRow);
        $this->assertSame(2, $mentionChecks->length);
        $this->assertTrue($mentionChecks->item(0)->hasAttribute('checked'));
        $this->assertFalse($mentionChecks->item(1)->hasAttribute('checked'));

        $this->assertSwitchState($html, 'notifications_member_preferences', true);
    }

    public function test_security_tab_renders_groups_and_all_switches_checked(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.settings.security'))->assertOk();
        $response->assertSee('Защита входа')
            ->assertSee('Сеансы')
            ->assertSee('Двухфакторная аутентификация')
            ->assertSee('Журнал событий')
            ->assertSee('Ограничивать попытки входа')
            ->assertSee('Неудачных попыток')
            ->assertSee('value="5"', false)
            ->assertSee('Время блокировки')
            ->assertSee('15 минут')
            ->assertSee('CAPTCHA при подозрительном входе')
            ->assertSee('Выход при бездействии')
            ->assertSee('30 минут')
            ->assertSee('Завершать сеансы при смене пароля')
            ->assertSee('Разрешить вход с нескольких устройств')
            ->assertSee('Активные сеансы')
            ->assertSee('Для кого обязательна')
            ->assertSee('Администраторы и модераторы')
            ->assertSee('Способ подтверждения')
            ->assertSee('Код из приложения')
            ->assertSee('Разрешить резервные коды')
            ->assertSee('Срок хранения записей')
            ->assertSee('90 дней')
            ->assertSee('Записывать действия администраторов')
            ->assertSee('Записывать неудачные попытки входа')
            ->assertSee('Открыть журнал');

        $html = $response->getContent();
        foreach ([
            'security_limit_logins', 'security_captcha_suspicious', 'security_2fa_backup',
            'security_sessions_on_password', 'security_multi_device',
            'security_log_admin', 'security_log_failed',
        ] as $name) {
            $this->assertSwitchState($html, $name, true);
        }

        $this->assertMatchesRegularExpression('/<button[^>]*type="button"[^>]*>\s*<svg[^>]*>.*?<\/svg>\s*Активные сеансы/su', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*type="button"[^>]*>\s*<svg[^>]*>.*?<\/svg>\s*Открыть журнал/su', $html);
    }

    public function test_integrations_tab_renders_services_statuses_and_controls(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.settings.integrations'))->assertOk();
        $response->assertSee('Аналитика')
            ->assertSee('Вход через соцсети')
            ->assertSee('Почта')
            ->assertSee('Защита от спама')
            ->assertSee('Google Analytics 4')
            ->assertSee('Яндекс Метрика')
            ->assertSee('Google')
            ->assertSee('Facebook')
            ->assertSee('SMTP')
            ->assertSee('Google reCAPTCHA')
            ->assertSee('Не подключено')
            ->assertSee('Подключить')
            ->assertSee('Адрес отправителя')
            ->assertSee('value="no-reply@driveit.site"', false)
            ->assertSee('Отправить тестовое письмо')
            ->assertSee('При регистрации')
            ->assertSee('При подозрительном входе')
            ->assertSee('name="integrations_ga_property_id"', false)
            ->assertSee('name="integrations_smtp_host"', false);

        $html = $response->getContent();
        $this->assertSame(0, substr_count($html, 'Подключено'));
        $this->assertSame(6, substr_count($html, 'Не подключено'));
        $this->assertSame(6, substr_count($html, 'Подключить'));

        $this->assertSwitchState($html, 'integrations_recaptcha_registration', true);
        $this->assertSwitchState($html, 'integrations_recaptcha_suspicious', true);
    }

    public function test_integrations_status_is_computed_from_real_configuration(): void
    {
        config([
            'services.google.client_id' => 'google-id',
            'services.google.client_secret' => 'google-secret',
            'mail.mailers.smtp.username' => 'mailer',
            'mail.mailers.smtp.password' => 'secret',
        ]);

        $html = $this->actingAs($this->admin)->get(route('admin.settings.integrations'))->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'Подключено'));
        $this->assertSame(4, substr_count($html, 'Не подключено'));
        $this->assertSame(2, substr_count($html, 'Настроить'));
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        return new DOMXPath($document);
    }

    private function assertSwitchState(string $html, string $name, bool $checked): void
    {
        $pattern = '/<input[^>]*type="checkbox"[^>]*name="' . preg_quote($name, '/') . '"[^>]*>/';
        $this->assertMatchesRegularExpression($pattern, $html, "Не найден переключатель {$name}");
        preg_match($pattern, $html, $match);
        if ($checked) {
            $this->assertStringContainsString('checked', $match[0], "Переключатель {$name} должен быть включён");
        } else {
            $this->assertStringNotContainsString('checked', $match[0], "Переключатель {$name} должен быть выключен");
        }
    }
}
