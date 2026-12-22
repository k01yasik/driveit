<?php

namespace Tests\Feature\Admin;

use App\Comment;
use App\Post;
use App\Report;
use App\Services\ReportService;
use App\Support\AdminNav;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $moderator;
    private User $author;
    private User $reporter;
    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-22 12:00:00');
        (new \SeoTableSeeder())->run();

        $this->admin = $this->makeUser('m.orlov', 'Михаил', 'Орлов');
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->moderator = $this->makeUser('mod.anna', 'Анна', 'Модератор');
        $this->moderator->assignRole(Role::findOrCreate('moderator', 'web'));
        $this->author = $this->makeUser('a.vetrova', 'Алина', 'Ветрова');
        $this->reporter = $this->makeUser('p.sidorov', 'Павел', 'Сидоров');

        $this->post = Post::factory()->for($this->author)->create([
            'name' => 'Маршрут по Карелии',
            'title' => 'Маршрут по Карелии',
            'slug' => 'karelia-route',
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_reports_index_shows_real_rows_tabs_and_filters(): void
    {
        $reports = app(ReportService::class);
        $postReport = $reports->create($this->reporter, 'post', $this->post->id, 'spam', 'Скрытая реклама в тексте');

        $commentId = $this->seedComment('Грубый комментарий под маршрутом', $this->author->id);
        $commentReport = $reports->create($this->reporter, 'comment', $commentId, 'insult', 'Оскорбление автора');

        $userReport = $reports->create($this->reporter, 'user', $this->author->id, 'ad', 'Спам в профиле');

        $reports->take($commentReport, $this->admin);
        $userReport->forceFill(['status' => Report::STATUS_CONFIRMED])->save();

        $response = $this->actingAs($this->admin)->get(route('admin.reports'));
        $response->assertOk()
            ->assertSee('Маршрут по Карелии')
            ->assertSee('Спам')
            ->assertSee('Оскорбление')
            ->assertSee('Скрытая реклама')
            ->assertSee('Павел Сидоров')
            ->assertSee('Начать проверку')
            ->assertSee(route('admin.reports.show', ['report' => $postReport->id]), false)
            ->assertViewHas('tabs', function (array $tabs): bool {
                $byLabel = collect($tabs)->keyBy('label');

                return $byLabel['Все']['count'] === 3
                    && $byLabel['Новые']['count'] === 1
                    && $byLabel['На проверке']['count'] === 1
                    && $byLabel['Подтверждённые']['count'] === 1
                    && $byLabel['Отклонённые']['count'] === 0;
            });

        $this->get(route('admin.reports', ['status' => Report::STATUS_REVIEWING]))
            ->assertOk()
            ->assertSee('Оскорбление автора')
            ->assertDontSee('Скрытая реклама в тексте');

        $this->get(route('admin.reports', ['reason' => 'spam']))
            ->assertOk()
            ->assertSee('Скрытая реклама в тексте')
            ->assertDontSee('Оскорбление автора');

        $this->get(route('admin.reports', ['type' => 'comment']))
            ->assertOk()
            ->assertSee('Грубый комментарий под маршрутом')
            ->assertDontSee('Маршрут по Карелии')
            ->assertSee('1–1 из 1');

        $this->get(route('admin.reports', ['q' => 'Спам в профиле']))
            ->assertOk()
            ->assertSee('Спам в профиле')
            ->assertDontSee('Оскорбление автора');

        $this->get(route('admin.reports'))
            ->assertOk()
            ->assertViewHas('pageUrlPattern', fn (string $pattern): bool => str_contains($pattern, 'page={page}'));

        $empty = $this->get(route('admin.reports', ['q' => 'несуществующий текст']));
        $empty->assertOk()->assertSee('Жалоб пока нет');
    }

    public function test_report_detail_take_and_assign_moderator(): void
    {
        $report = app(ReportService::class)->create($this->reporter, 'post', $this->post->id, 'route_error', 'Неверная дорога');

        $this->actingAs($this->admin)->get(route('admin.reports.show', ['report' => $report->id]))
            ->assertOk()
            ->assertSee('Обращение №' . $report->id)
            ->assertSee('Неверная дорога')
            ->assertSee('Маршрут по Карелии')
            ->assertSee('Взять на проверку')
            ->assertSee('Подтвердить жалобу')
            ->assertSee('Отклонить жалобу')
            ->assertSee('Перейти к объекту');

        $this->post(route('admin.reports.take', ['report' => $report->id]))
            ->assertRedirect(route('admin.reports.show', ['report' => $report->id]))
            ->assertSessionHas('admin_status');

        $report->refresh();
        $this->assertSame(Report::STATUS_REVIEWING, $report->status);
        $this->assertSame($this->admin->id, (int) $report->moderator_id);
        $this->assertDatabaseHas('moderation_logs', ['action' => 'report.taken', 'subject_id' => $report->id]);

        $this->post(route('admin.reports.assign', ['report' => $report->id]), [
            'moderator_id' => $this->moderator->id,
        ])->assertRedirect();

        $report->refresh();
        $this->assertSame($this->moderator->id, (int) $report->moderator_id);
        $this->assertDatabaseHas('moderation_logs', ['action' => 'report.assigned', 'subject_id' => $report->id]);

        $this->post(route('admin.reports.assign', ['report' => $report->id]), [
            'moderator_id' => 999999,
        ])->assertSessionHasErrors('moderator_id');
    }

    public function test_confirm_report_hides_comment_and_bans_author(): void
    {
        $commentId = $this->seedComment('Нарушающий комментарий', $this->author->id);
        $report = app(ReportService::class)->create($this->reporter, 'comment', $commentId, 'insult', 'Оскорбления');

        $this->actingAs($this->admin)->post(route('admin.reports.confirm', ['report' => $report->id]), [
            'resolution' => 'Нарушение подтверждено',
            'hide_content' => '1',
            'ban_author' => '1',
        ])->assertRedirect(route('admin.reports.show', ['report' => $report->id]));

        $report->refresh();
        $this->assertSame(Report::STATUS_CONFIRMED, $report->status);
        $this->assertSame('Нарушение подтверждено', $report->resolution);
        $this->assertNotNull($report->reviewed_at);
        $this->assertSame($this->admin->id, (int) $report->moderator_id);

        $comment = Comment::findOrFail($commentId);
        $this->assertSame(Comment::STATUS_HIDDEN, $comment->status);
        $this->assertFalse((bool) $comment->is_verified);
        $this->assertDatabaseHas('rips', ['user_id' => $this->author->id]);
        $this->assertDatabaseHas('moderation_logs', ['action' => 'report.confirmed', 'subject_id' => $report->id]);

        $resolved = $this->reporter->notifications()->get()->first(
            fn ($notification): bool => ($notification->data['title'] ?? null) === 'Жалоба подтверждена'
        );
        $this->assertNotNull($resolved);
        $this->assertStringContainsString('Нарушение подтверждено', $resolved->data['body']);
    }

    public function test_confirm_post_report_unpublishes_post_and_reject_keeps_content(): void
    {
        $service = app(ReportService::class);
        $report = $service->create($this->reporter, 'post', $this->post->id, 'spam');

        $this->actingAs($this->admin)->post(route('admin.reports.confirm', ['report' => $report->id]), [
            'hide_content' => '1',
        ])->assertRedirect();

        $this->post->refresh();
        $this->assertFalse((bool) $this->post->is_published);
        $this->get(route('posts.show', 'karelia-route'))->assertNotFound();

        $other = Post::factory()->for($this->author)->create([
            'name' => 'Вторая публикация',
            'title' => 'Вторая публикация',
            'slug' => 'second-post',
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);
        $secondReport = $service->create($this->reporter, 'post', $other->id, 'duplicate', 'Дубль');

        $this->post(route('admin.reports.reject', ['report' => $secondReport->id]), [
            'resolution' => 'Нарушение не подтвердилось',
        ])->assertRedirect(route('admin.reports.show', ['report' => $secondReport->id]));

        $secondReport->refresh();
        $this->assertSame(Report::STATUS_REJECTED, $secondReport->status);
        $this->assertSame('Нарушение не подтвердилось', $secondReport->resolution);
        $this->assertTrue((bool) $other->fresh()->is_published);
        $this->get(route('posts.show', 'second-post'))->assertOk();

        $rejected = $this->reporter->notifications()->get()->first(
            fn ($notification): bool => ($notification->data['title'] ?? null) === 'Жалоба отклонена'
        );
        $this->assertNotNull($rejected);
    }

    public function test_new_reports_counter_is_real_in_nav_and_overview(): void
    {
        $service = app(ReportService::class);
        $first = $service->create($this->reporter, 'post', $this->post->id, 'spam');

        $this->assertSame(1, AdminNav::newReports());

        $this->actingAs($this->admin)->get(route('admin.index'))
            ->assertOk()
            ->assertViewHas('moderation', fn (array $moderation): bool => $moderation['reports'] === 1);

        $service->take($first, $this->admin);
        $this->assertSame(0, AdminNav::newReports());
        $this->get(route('admin.index'))
            ->assertOk()
            ->assertViewHas('moderation', fn (array $moderation): bool => $moderation['reports'] === 0 && $moderation['total'] === 0);
    }

    private function seedComment(string $text, int $userId): int
    {
        return DB::table('comments')->insertGetId([
            'post_id' => $this->post->id,
            'user_id' => $userId,
            'message' => $text,
            'is_verified' => true,
            'status' => Comment::STATUS_PUBLISHED,
            'level' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeUser(string $username, string $first, string $last): User
    {
        $id = DB::table('users')->insertGetId([
            'username' => $username,
            'email' => $username . '@example.test',
            'email_verified_at' => now(),
            'password' => bcrypt('secret'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('profiles')->insert([
            'user_id' => $id,
            'avatar' => '/images/admin/avatar-orlov.jpg',
            'public' => true,
            'first_name' => $first,
            'last_name' => $last,
        ]);

        return User::findOrFail($id);
    }
}
