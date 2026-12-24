<?php

namespace Tests\Feature\Admin;

use App\Category;
use App\Post;
use App\Services\GoogleAnalyticsService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StatisticsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-20 15:00:00');
        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'm.orlov',
            'email' => 'orlov@example.com',
            'email_verified_at' => now(),
            'created_at' => Carbon::parse('2026-12-10 10:00:00'),
        ]);
        DB::table('profiles')->insert([
            'user_id' => $this->admin->id,
            'avatar' => '/images/admin/avatar-orlov.jpg',
            'public' => true,
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_statistics_renders_real_kpi_attendance_traffic_popular_posts_and_devices(): void
    {
        foreach (['2026-12-18 09:00:00', '2026-12-19 09:00:00'] as $createdAt) {
            $id = DB::table('users')->insertGetId([
                'username' => 'u' . substr($createdAt, 8, 2),
                'email' => 'u' . substr($createdAt, 8, 2) . '@example.test',
                'email_verified_at' => now(),
                'password' => bcrypt('secret'),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
            DB::table('profiles')->insert([
                'user_id' => $id, 'avatar' => '', 'public' => true,
                'first_name' => 'Новый', 'last_name' => 'Участник',
            ]);
        }

        $journal = Category::where('name', 'journal')->firstOrFail();
        $routes = Category::where('name', 'routes')->firstOrFail();

        $popular = Post::factory()->for($this->admin)->create([
            'name' => 'BMW E46: на что смотреть',
            'title' => 'BMW E46: на что смотреть',
            'image_path' => '/images/admin/real-popular.jpg',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-18 12:00:00'),
            'views' => 8420,
        ]);
        $popular->categories()->attach($journal);
        DB::table('post_views_daily')->insert([
            'post_id' => $popular->id,
            'view_date' => now()->toDateString(),
            'views' => 8420,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('ratings')->insert([
            ['post_id' => $popular->id, 'user_id' => $this->admin->id, 'rating' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('comments')->insert([
            'post_id' => $popular->id, 'user_id' => $this->admin->id, 'message' => 'Отличная статья',
            'is_verified' => true, 'level' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $routePost = Post::factory()->for($this->admin)->create([
            'name' => 'По Карелии на машине',
            'title' => 'По Карелии на машине',
            'image_path' => '',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-17 12:00:00'),
            'views' => 6750,
        ]);
        $routePost->categories()->attach($routes);
        DB::table('post_views_daily')->insert([
            'post_id' => $routePost->id,
            'view_date' => now()->toDateString(),
            'views' => 6750,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->mock(GoogleAnalyticsService::class, function ($mock): void {
            $mock->shouldReceive('getDashboardData')
                ->once()
                ->andReturn([
                    'datesQuery' => ['2026-12-14', '2026-12-15', '2026-12-16', '2026-12-17', '2026-12-18', '2026-12-19', '2026-12-20'],
                    'usersQuery' => [40, 50, 60, 70, 80, 90, 100],
                    'previousUsersQuery' => [10, 20, 30, 40, 50, 60, 70],
                    'current' => ['users' => 300, 'views' => 1200, 'sessions' => 450, 'avgDuration' => 222],
                    'previous' => ['users' => 200, 'views' => 1000, 'sessions' => 400, 'avgDuration' => 200],
                    'sourcesQuery' => [
                        ['label' => 'Organic Search', 'value' => 460],
                        ['label' => 'Direct', 'value' => 260],
                        ['label' => 'Organic Social', 'value' => 180],
                        ['label' => 'Referral', 'value' => 100],
                    ],
                    'devicesQuery' => [
                        ['label' => 'mobile', 'value' => 680],
                        ['label' => 'desktop', 'value' => 270],
                        ['label' => 'tablet', 'value' => 50],
                    ],
                ]);
        });

        $response = $this->actingAs($this->admin)->get(route('admin.statistics'));

        $response->assertOk()
            ->assertSeeInOrder(['href="' . route('admin.statistics') . '"', 'admin-nav__link is-active'], false)
            ->assertSee('14–20 дек 2026')
            ->assertSee('Скачать отчёт')
            ->assertSee('Посетители')
            ->assertSee('300')
            ->assertSee('+50%')
            ->assertSee('Просмотры')
            ->assertSee('1 200')
            ->assertSee('+20%')
            ->assertSee('Новые участники')
            ->assertSee('+100%')
            ->assertSee('Среднее время')
            ->assertSee('3 мин 42 с')
            ->assertSee('+11%')
            ->assertSee('Посещаемость')
            ->assertSee('14 дек')
            ->assertSee('20 дек')
            ->assertSee('Источники трафика')
            ->assertSee('100%')
            ->assertSee('Поиск')
            ->assertSee('46%')
            ->assertSee('Прямые')
            ->assertSee('26%')
            ->assertSee('Соцсети')
            ->assertSee('18%')
            ->assertSee('Ссылки')
            ->assertSee('10%')
            ->assertSee('admin-donut__segment', false)
            ->assertSee('#8250E8', false)
            ->assertSee('#149EEA', false)
            ->assertSee('#FF982B', false)
            ->assertSee('#12B8BC', false)
            ->assertSee('Популярные публикации')
            ->assertSee('href="' . route('admin.posts') . '"', false)
            ->assertSee('BMW E46: на что смотреть')
            ->assertSee('Бортжурнал')
            ->assertSee('8 420')
            ->assertSee('images/admin/real-popular.jpg', false)
            ->assertSee('href="' . route('admin.posts.show', ['id' => $popular->id]) . '"', false)
            ->assertSee('По Карелии на машине')
            ->assertSee('Маршрут')
            ->assertSee('6 750')
            ->assertSee('images/admin/post-placeholder.svg', false)
            ->assertSee('Устройства')
            ->assertSee('Смартфоны')
            ->assertSee('68%')
            ->assertSee('Компьютеры')
            ->assertSee('27%')
            ->assertSee('Планшеты')
            ->assertSee('5%')
            ->assertSee('aria-valuenow="68"', false)
            ->assertSee('aria-valuenow="27"', false)
            ->assertSee('aria-valuenow="5"', false)
            ->assertDontSee('24 860')
            ->assertDontSee('78 420')
            ->assertDontSee('Выбор зимних шин')
            ->assertDontSee('Первый сезон на MX-5');
    }

    public function test_statistics_header_splits_export_action_from_period_filters(): void
    {
        $this->mock(GoogleAnalyticsService::class, function ($mock): void {
            $mock->shouldReceive('getDashboardData')->andReturn([]);
        });

        $html = $this->actingAs($this->admin)->get(route('admin.statistics'))->assertOk()->getContent();
        $xpath = $this->xpath($html);

        // Первая строка: заголовок «Статистика» и кнопка «Скачать отчёт» в шапке страницы.
        $head = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " admin-page-head ")]');
        $this->assertSame(1, $head->length, 'Не найден блок заголовка страницы');
        $headTitle = $xpath->query('.//h1[contains(@class,"admin-page-title")]', $head->item(0));
        $this->assertSame('Статистика', trim($headTitle->item(0)->textContent));
        // Экспорт — вторичная кнопка: главное действие экрана — «Применить» у фильтра.
        $exportLink = $xpath->query('.//a[contains(@class,"admin-btn--secondary")]', $head->item(0));
        $this->assertSame(1, $exportLink->length, 'Кнопка «Скачать отчёт» должна быть в строке заголовка');
        $this->assertStringContainsString('Скачать отчёт', $exportLink->item(0)->textContent);
        $this->assertSame(
            0,
            $xpath->query('.//form[contains(@class,"admin-period-form")]', $head->item(0))->length,
            'Форма периода не должна оставаться в строке заголовка'
        );

        // Вторая строка: период, даты и «Применить» одной строкой под заголовком.
        $toolbar = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " admin-page-toolbar ")]');
        $this->assertSame(1, $toolbar->length, 'Не найдена отдельная строка фильтров под заголовком');
        $form = $xpath->query('.//form[contains(@class,"admin-period-form")]', $toolbar->item(0));
        $this->assertSame(1, $form->length, 'Форма периода должна быть внутри строки фильтров');
        $this->assertSame(1, $xpath->query('.//select[@name="period"]', $form->item(0))->length);
        $this->assertSame(1, $xpath->query('.//input[@type="date" and @name="from"]', $form->item(0))->length);
        $this->assertSame(1, $xpath->query('.//input[@type="date" and @name="to"]', $form->item(0))->length);
        $this->assertStringContainsString('Применить', $form->item(0)->textContent);
        $this->assertLessThan(
            strpos($html, 'class="admin-stats"'),
            strpos($html, 'class="admin-page-toolbar"'),
            'Строка фильтров должна идти до карточек статистики'
        );
    }

    public function test_statistics_shows_empty_state_without_google_analytics(): void
    {
        config(['analytics.property_id' => null]);

        $this->actingAs($this->admin)->get(route('admin.statistics'))
            ->assertOk()
            ->assertSee('Нет данных Google Analytics')
            ->assertDontSee('24 860')
            ->assertDontSee('46%')
            ->assertDontSee('68%')
            ->assertViewHas('trafficSources', [])
            ->assertViewHas('devices', [])
            ->assertViewHas('kpi', function (array $kpi): bool {
                $byLabel = collect($kpi)->keyBy('label');

                return $byLabel['Посетители']['value'] === '—'
                    && $byLabel['Просмотры']['value'] === '—'
                    && $byLabel['Среднее время']['value'] === '—';
            });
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
