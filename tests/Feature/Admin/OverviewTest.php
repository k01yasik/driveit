<?php

namespace Tests\Feature\Admin;

use App\Services\GoogleAnalyticsService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'm.orlov',
            'email' => 'orlov@example.com',
            'email_verified_at' => now(),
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

    public function test_overview_renders_kpi_attendance_moderation_and_lists(): void
    {
        $postId = DB::table('posts')->insertGetId([
            'slug' => 'demo-post',
            'title' => 'Демо-публикация',
            'description' => 'Описание',
            'name' => 'Демо-публикация',
            'caption' => 'Описание',
            'body' => '<p>Текст</p>',
            'image_path' => '/images/admin/post-1.jpg',
            'is_published' => true,
            'date_published' => now(),
            'user_id' => $this->admin->id,
            'views' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $now = now();
        foreach ([false, false, true] as $verified) {
            DB::table('comments')->insert([
                'user_id' => $this->admin->id,
                'post_id' => $postId,
                'message' => 'Комментарий',
                'is_verified' => $verified,
                'level' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->actingAs($this->admin)->get(route('admin.index'))
            ->assertOk()
            ->assertSeeInOrder(['href="' . route('admin.index') . '"', 'admin-nav__link is-active'], false)
            ->assertSee('За 7 дней')
            ->assertSee('Создать пост')
            ->assertSee('href="' . route('admin.posts.create') . '"', false)
            ->assertSee('Посетители')
            ->assertSee('24 860')
            ->assertSee('+12%')
            ->assertSee('Новые участники')
            ->assertSee('348')
            ->assertSee('+8%')
            ->assertSee('Публикации')
            ->assertSee('126')
            ->assertSee('+15%')
            ->assertSee('Комментарии')
            ->assertSee('1 284')
            ->assertSee('+9%')
            ->assertSee('Посещаемость')
            ->assertSee('Эта неделя')
            ->assertSee('Прошлая')
            ->assertSee('14 дек')
            ->assertSee('20 дек')
            ->assertSee('6 000')
            ->assertSee('role="img"', false)
            ->assertSee('<desc', false)
            ->assertSee('На модерации')
            ->assertSee('Всего на модерации: 9')
            ->assertSee('Перейти к модерации')
            ->assertSee('href="' . route('admin.comments.unpublished') . '"', false)
            ->assertSee('href="' . route('admin.posts') . '"', false)
            ->assertSee('href="' . route('admin.reports') . '"', false)
            ->assertSee('Последние публикации')
            ->assertSee('Все публикации')
            ->assertSee('BMW E46: на что смотреть')
            ->assertSee('Михаил Орлов')
            ->assertSee('Опубликовано')
            ->assertSee('На проверке')
            ->assertSee('Запланировано')
            ->assertSee('14:32')
            ->assertSee('images/admin/post-1.jpg', false)
            ->assertSee('Новые комментарии')
            ->assertSee('Павел Морозов')
            ->assertSee('Какой расход по трассе?')
            ->assertSee('Мария Белова')
            ->assertSee('Спасибо за маршрут!')
            ->assertSee('Денис Котов')
            ->assertSee('На какой резине ездите?')
            ->assertSee('14:40')
            ->assertSee('images/admin/avatar-morozov.jpg', false)
            ->assertSee('aria-label="Действия с публикацией', false)
            ->assertViewHas('moderation', function (array $moderation): bool {
                return $moderation['comments'] === 2
                    && $moderation['posts'] === 4
                    && $moderation['reports'] === 3
                    && $moderation['total'] === 9;
            });
    }

    public function test_overview_builds_attendance_chart_from_analytics(): void
    {
        $dates = [];
        $users = [];
        for ($i = 0; $i < 14; $i++) {
            $dates[] = now()->subDays(13 - $i)->toFormattedDateString();
            $users[] = 100 + $i;
        }

        $this->mock(GoogleAnalyticsService::class, function ($mock) use ($dates, $users): void {
            $mock->shouldReceive('getDashboardData')->once()->andReturn([
                'datesQuery' => $dates,
                'usersQuery' => $users,
            ]);
        });

        $this->actingAs($this->admin)->get(route('admin.index'))
            ->assertOk()
            ->assertViewHas('attendance', function (array $attendance): bool {
                return $attendance['current'] === [107, 108, 109, 110, 111, 112, 113]
                    && $attendance['previous'] === [100, 101, 102, 103, 104, 105, 106]
                    && count($attendance['labels']) === 7;
            })
            ->assertSee('113');
    }

    public function test_overview_falls_back_to_demo_data_when_analytics_is_empty(): void
    {
        config(['analytics.property_id' => null]);

        $this->actingAs($this->admin)->get(route('admin.index'))
            ->assertOk()
            ->assertViewHas('analytics', [])
            ->assertViewHas('attendance', function (array $attendance): bool {
                return $attendance['current'] === [2600, 2850, 2520, 3650, 3350, 4100, 4870]
                    && $attendance['previous'] === [1950, 2080, 2180, 2380, 2520, 2920, 3480]
                    && $attendance['labels'] === ['14 дек', '15 дек', '16 дек', '17 дек', '18 дек', '19 дек', '20 дек'];
            })
            ->assertSee('2 600')
            ->assertSee('4 870');
    }
}
