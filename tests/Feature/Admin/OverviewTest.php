<?php

namespace Tests\Feature\Admin;

use App\Comment;
use App\Post;
use App\Services\GoogleAnalyticsService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OverviewTest extends TestCase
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

    public function test_overview_renders_real_kpi_attendance_moderation_and_lists(): void
    {
        $author = $this->makeAuthor('a.vetrova', 'Алина', 'Ветрова', '2026-12-18 09:00:00');
        $commenter = $this->makeAuthor('p.morozov', 'Павел', 'Морозов', '2026-12-19 10:00:00');

        $published = Post::factory()->for($this->admin)->create([
            'name' => 'Обзор новых шин',
            'title' => 'Обзор новых шин',
            'image_path' => '/images/admin/real-cover.jpg',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-18 14:32:00'),
            'created_at' => Carbon::parse('2026-12-20 14:32:00'),
        ]);
        Post::factory()->for($author)->create([
            'name' => 'Запланированная статья',
            'title' => 'Запланированная статья',
            'image_path' => '',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-25 11:00:00'),
            'created_at' => Carbon::parse('2026-12-20 13:00:00'),
        ]);
        Post::factory()->for($this->admin)->create([
            'name' => 'Новая заметка',
            'title' => 'Новая заметка',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-19 10:00:00'),
            'created_at' => Carbon::parse('2026-12-19 10:00:00'),
        ]);
        Post::factory()->for($this->admin)->create([
            'name' => 'Прошлая публикация',
            'title' => 'Прошлая публикация',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-10 12:00:00'),
            'created_at' => Carbon::parse('2026-12-10 12:00:00'),
        ]);

        $firstCommentId = null;
        foreach ([false, false, true] as $index => $verified) {
            $id = DB::table('comments')->insertGetId([
                'user_id' => $commenter->id,
                'post_id' => $published->id,
                'message' => 'Какой расход по трассе?',
                'is_verified' => $verified,
                'level' => 0,
                'created_at' => Carbon::parse('2026-12-20 14:40:00'),
                'updated_at' => Carbon::parse('2026-12-20 14:40:00'),
            ]);
            if ($index === 0) {
                $firstCommentId = $id;
            }
        }
        DB::table('comments')->insert([
            'user_id' => $this->admin->id,
            'post_id' => $published->id,
            'message' => 'Прошлый комментарий',
            'is_verified' => true,
            'level' => 0,
            'created_at' => Carbon::parse('2026-12-10 12:00:00'),
            'updated_at' => Carbon::parse('2026-12-10 12:00:00'),
        ]);

        $this->mock(GoogleAnalyticsService::class, function ($mock): void {
            $mock->shouldReceive('getDashboardData')
                ->once()
                ->withArgs(fn ($start, $end) => $start->format('Y-m-d') === '2026-12-14'
                    && $end->format('Y-m-d') === '2026-12-20')
                ->andReturn([
                    'datesQuery' => ['2026-12-14', '2026-12-15', '2026-12-16', '2026-12-17', '2026-12-18', '2026-12-19', '2026-12-20'],
                    'usersQuery' => [40, 50, 60, 70, 80, 90, 100],
                    'previousUsersQuery' => [10, 20, 30, 40, 50, 60, 70],
                    'current' => ['users' => 300, 'views' => 1200, 'sessions' => 450, 'avgDuration' => 222],
                    'previous' => ['users' => 200, 'views' => 1000, 'sessions' => 400, 'avgDuration' => 200],
                ]);
        });

        $response = $this->actingAs($this->admin)->get(route('admin.index'));

        $response->assertOk()
            ->assertSeeInOrder(['href="' . route('admin.index') . '"', 'admin-nav__link is-active'], false)
            ->assertSee('За 7 дней')
            ->assertSee('Создать пост')
            ->assertSee('href="' . route('admin.posts.create') . '"', false)
            ->assertSee('Посетители')
            ->assertSee('300')
            ->assertSee('+50%')
            ->assertSee('Новые участники')
            ->assertSee('Публикации')
            ->assertSee('Комментарии')
            ->assertSee('Посещаемость')
            ->assertSee('Эта неделя')
            ->assertSee('Прошлая')
            ->assertSee('14 дек')
            ->assertSee('20 дек')
            ->assertSee('100')
            ->assertSee('role="img"', false)
            ->assertSee('На модерации')
            ->assertSee('Всего на модерации: 2')
            ->assertSee('Перейти к модерации')
            ->assertSee('href="' . route('admin.comments.unpublished') . '"', false)
            ->assertSee('href="' . route('admin.posts') . '"', false)
            ->assertSee('href="' . route('admin.reports') . '"', false)
            ->assertSee('Последние публикации')
            ->assertSee('Все публикации')
            ->assertSee('Обзор новых шин')
            ->assertSee('Запланированная статья')
            ->assertSee('Запланировано')
            ->assertSee('Опубликовано')
            ->assertSee('images/admin/real-cover.jpg', false)
            ->assertSee('images/admin/post-placeholder.svg', false)
            ->assertSee('href="' . route('admin.posts.show', ['id' => $published->id]) . '"', false)
            ->assertSee('Новые комментарии')
            ->assertSee('Павел Морозов')
            ->assertSee('Какой расход по трассе?')
            ->assertSee('14:40')
            ->assertSee('images/admin/avatar-morozov.jpg', false)
            ->assertSee('href="' . route('admin.comment.edit', ['comment' => $firstCommentId]) . '"', false)
            ->assertSee('aria-label="Действия с публикацией', false)
            ->assertDontSee('24 860')
            ->assertDontSee('1 284')
            ->assertDontSee('BMW E46: на что смотреть')
            ->assertDontSee('Мария Белова')
            ->assertDontSee('Денис Котов')
            ->assertViewHas('moderation', function (array $moderation): bool {
                return $moderation['comments'] === 2
                    && $moderation['posts'] === 0
                    && $moderation['reports'] === 0
                    && $moderation['total'] === 2;
            })
            ->assertViewHas('kpi', function (array $kpi): bool {
                $byLabel = collect($kpi)->keyBy('label');

                return $byLabel['Посетители']['value'] === '300'
                    && $byLabel['Посетители']['delta'] === '+50%'
                    && $byLabel['Новые участники']['value'] === '2'
                    && $byLabel['Новые участники']['delta'] === '+100%'
                    && $byLabel['Публикации']['value'] === '2'
                    && $byLabel['Публикации']['delta'] === '+100%'
                    && $byLabel['Комментарии']['value'] === '3'
                    && $byLabel['Комментарии']['delta'] === '+200%';
            })
            ->assertViewHas('attendance', function (array $attendance): bool {
                return $attendance['current'] === [40, 50, 60, 70, 80, 90, 100]
                    && $attendance['previous'] === [10, 20, 30, 40, 50, 60, 70]
                    && $attendance['labels'][0] === '14 дек'
                    && $attendance['labels'][6] === '20 дек';
            });
    }

    public function test_overview_header_splits_create_action_from_period_filters(): void
    {
        $this->mock(GoogleAnalyticsService::class, function ($mock): void {
            $mock->shouldReceive('getDashboardData')->andReturn([]);
        });

        $html = $this->actingAs($this->admin)->get(route('admin.index'))->assertOk()->getContent();
        $xpath = $this->xpath($html);

        // Первая строка: заголовок «Обзор» и кнопка «Создать пост» в шапке страницы.
        $head = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " admin-page-head ")]');
        $this->assertSame(1, $head->length, 'Не найден блок заголовка страницы');
        $headTitle = $xpath->query('.//h1[contains(@class,"admin-page-title")]', $head->item(0));
        $this->assertSame('Обзор', trim($headTitle->item(0)->textContent));
        $createLink = $xpath->query('.//a[contains(@class,"admin-btn--primary")]', $head->item(0));
        $this->assertSame(1, $createLink->length, 'Кнопка «Создать пост» должна быть в строке заголовка');
        $this->assertStringContainsString('Создать пост', $createLink->item(0)->textContent);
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
            strpos($html, 'class="admin-overview"'),
            strpos($html, 'class="admin-page-toolbar"'),
            'Строка фильтров должна идти до карточек обзора'
        );

        // На широком экране строка фильтров — один горизонтальный ряд без переноса.
        $sass = (string) file_get_contents(resource_path('assets/sass/_admin.scss'));
        $this->assertMatchesRegularExpression('/\.admin-period-form\s*\{[^}]*display:\s*flex;[^}]*\}/s', $sass);
    }

    public function test_overview_period_selector_changes_the_reporting_period(): void
    {
        $this->mock(GoogleAnalyticsService::class, function ($mock): void {
            $mock->shouldReceive('getDashboardData')
                ->once()
                ->withArgs(fn ($start, $end) => $start->format('Y-m-d') === '2026-11-21'
                    && $end->format('Y-m-d') === '2026-12-20')
                ->andReturn([]);
        });

        $this->actingAs($this->admin)->get(route('admin.index', ['period' => 30]))
            ->assertOk()
            ->assertSee('За 30 дней')
            ->assertViewHas('period', fn (array $period): bool => $period['days'] === 30);
    }

    public function test_overview_shows_empty_state_without_google_analytics_and_no_demo_numbers(): void
    {
        config(['analytics.property_id' => null]);

        $this->actingAs($this->admin)->get(route('admin.index'))
            ->assertOk()
            ->assertViewHas('analytics', [])
            ->assertViewHas('attendance', fn (array $attendance): bool => $attendance['current'] === []
                && $attendance['previous'] === []
                && $attendance['labels'] === [])
            ->assertSee('Нет данных Google Analytics')
            ->assertDontSee('2 600')
            ->assertDontSee('4 870')
            ->assertDontSee('24 860')
            ->assertViewHas('kpi', function (array $kpi): bool {
                $byLabel = collect($kpi)->keyBy('label');

                return $byLabel['Посетители']['value'] === '—'
                    && $byLabel['Посетители']['delta'] === '—';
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

    private function makeAuthor(string $username, string $firstName, string $lastName, string $createdAt): User
    {
        $id = DB::table('users')->insertGetId([
            'username' => $username,
            'email' => $username . '@example.test',
            'email_verified_at' => now(),
            'password' => bcrypt('secret'),
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
        DB::table('profiles')->insert([
            'user_id' => $id,
            'avatar' => '/images/admin/avatar-morozov.jpg',
            'public' => true,
            'first_name' => $firstName,
            'last_name' => $lastName,
        ]);

        return User::findOrFail($id);
    }
}
