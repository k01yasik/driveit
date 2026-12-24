<?php

namespace Tests\Feature\Admin;

use App\Services\GoogleAnalyticsService;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * UX-доработки по итогам аудита админки:
 *  - M10: форма «Новая категория» занимала весь первый экран — сворачиваем в <details>,
 *    при ошибке валидации раскрываем;
 *  - M6: легенда графика показывалась без данных, пустое состояние GA не подсказывало,
 *    где проверить подключение, а отрицательная динамика KPI красилась как успех;
 *  - M11: кнопка «Загрузить» активна без выбранного файла.
 */
class AdminUxStageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();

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

    private function emptyAnalytics(): void
    {
        $this->mock(GoogleAnalyticsService::class, function ($mock): void {
            $mock->shouldReceive('getDashboardData')->andReturn([]);
        });
    }

    public function test_categories_create_form_is_collapsible_and_opens_on_validation_error(): void
    {
        $html = $this->actingAs($this->admin)->get(route('admin.categories'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<details[^>]*class="[^"]*admin-category-form[^"]*"/',
            $html,
            'Форма «Новая категория» должна быть свёрнутой (<details>)'
        );
        $this->assertStringContainsString('<summary', $html);
        $this->assertDoesNotMatchRegularExpression('/<details[^>]*class="[^"]*admin-category-form[^"]*"[^>]*\bopen\b/', $html);

        $this->actingAs($this->admin)
            ->from(route('admin.categories'))
            ->post(route('admin.categories.store'), ['name' => '', 'displayname' => ''])
            ->assertSessionHasErrors(['name', 'displayname']);

        $html = $this->actingAs($this->admin)->get(route('admin.categories'))->getContent();

        $this->assertMatchesRegularExpression(
            '/<details[^>]*class="[^"]*admin-category-form[^"]*"[^>]*\bopen\b/',
            $html,
            'После ошибки валидации форма должна быть раскрыта'
        );
    }

    public function test_media_upload_button_is_disabled_until_a_file_is_chosen(): void
    {
        $html = $this->actingAs($this->admin)->get(route('admin.media'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<button[^>]*type="submit"[^>]*\bdisabled\b[^>]*>[^<]*<\/button>|<button[^>]*\bdisabled\b[^>]*type="submit"[^>]*>/',
            $html,
            'Кнопка «Загрузить» должна быть disabled, пока файл не выбран'
        );
    }

    public function test_overview_hides_chart_legend_and_links_to_integrations_when_analytics_is_empty(): void
    {
        $this->emptyAnalytics();

        $html = $this->actingAs($this->admin)->get(route('admin.index'))->assertOk()->getContent();

        $this->assertStringNotContainsString('admin-chart-legend', $html, 'Легенда графика без данных — лишняя');
        $this->assertStringContainsString(
            route('admin.settings.integrations'),
            $html,
            'Пустое состояние GA должно вести в настройки интеграций'
        );
    }

    public function test_kpi_negative_delta_is_marked_as_down(): void
    {
        $this->emptyAnalytics();

        $period = \App\Support\AnalyticsPeriod::resolve(null, null, null, null);
        $previous = Carbon::parse($period['previousStart'])->addHour();
        User::factory()->count(4)->create(['created_at' => $previous, 'updated_at' => $previous]);
        User::factory()->create(['created_at' => Carbon::parse($period['start'])->addHour()]);

        $html = $this->actingAs($this->admin)->get(route('admin.index'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/admin-kpi__delta--down[^>]*>\s*−\d+%/u',
            $html,
            'Отрицательная динамика KPI должна помечаться как спад (не зелёным)'
        );
    }

    public function test_statistics_hides_chart_legend_when_analytics_is_empty(): void
    {
        $this->emptyAnalytics();

        $html = $this->actingAs($this->admin)->get(route('admin.statistics'))->assertOk()->getContent();

        $this->assertStringNotContainsString('admin-chart-legend', $html);
    }
}
