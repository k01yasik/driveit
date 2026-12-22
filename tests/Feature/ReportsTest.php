<?php

namespace Tests\Feature;

use App\Comment;
use App\Post;
use App\Report;
use App\Services\ReportService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $author;
    private User $reporter;
    private User $admin;
    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();

        $this->admin = $this->makeUser('m.orlov', 'Михаил', 'Орлов');
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->author = $this->makeUser('a.vetrova', 'Алина', 'Ветрова');
        $this->reporter = $this->makeUser('p.sidorov', 'Павел', 'Сидоров');

        $this->post = Post::factory()->for($this->author)->create([
            'name' => 'Публикация для жалобы',
            'title' => 'Публикация для жалобы',
            'slug' => 'reportable-post',
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);
    }

    public function test_guest_cannot_submit_report(): void
    {
        $this->post(route('reports.store'), [
            'reportable_type' => 'post',
            'reportable_id' => $this->post->id,
            'reason' => 'spam',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_user_can_report_post_and_staff_gets_notification(): void
    {
        $response = $this->actingAs($this->reporter)
            ->from(route('posts.show', 'reportable-post'))
            ->post(route('reports.store'), [
                'reportable_type' => 'post',
                'reportable_id' => $this->post->id,
                'reason' => 'spam',
                'description' => 'Скрытая реклама в тексте',
            ]);

        $response->assertRedirect(route('posts.show', 'reportable-post'))
            ->assertSessionHas('report_status');

        $report = Report::query()->firstOrFail();
        $this->assertSame($this->reporter->id, (int) $report->user_id);
        $this->assertSame('post', $report->typeKey());
        $this->assertSame($this->post->id, (int) $report->reportable_id);
        $this->assertSame('spam', $report->reason);
        $this->assertSame(Report::STATUS_NEW, $report->status);
        $this->assertSame('Скрытая реклама в тексте', $report->description);

        $this->assertDatabaseHas('moderation_logs', ['action' => 'report.created', 'subject_id' => $report->id]);
        $this->assertCount(1, $this->admin->notifications()->get());
        $this->assertSame('Новая жалоба', $this->admin->notifications()->first()->data['title']);
        $this->assertCount(0, $this->reporter->notifications()->get());
    }

    public function test_duplicate_open_report_and_self_report_are_rejected(): void
    {
        $payload = [
            'reportable_type' => 'post',
            'reportable_id' => $this->post->id,
            'reason' => 'insult',
        ];

        $this->actingAs($this->reporter)->post(route('reports.store'), $payload)->assertSessionHasNoErrors();
        $this->post(route('reports.store'), $payload)->assertSessionHasErrors('reportable');
        $this->assertDatabaseCount('reports', 1);

        $this->actingAs($this->author)->post(route('reports.store'), [
            'reportable_type' => 'post',
            'reportable_id' => $this->post->id,
            'reason' => 'spam',
        ])->assertSessionHasErrors('reportable');

        $this->post(route('reports.store'), [
            'reportable_type' => 'post',
            'reportable_id' => $this->post->id,
            'reason' => 'unknown-reason',
        ])->assertSessionHasErrors('reason');

        $this->post(route('reports.store'), [
            'reportable_type' => 'user',
            'reportable_id' => $this->author->id,
            'reason' => 'spam',
        ])->assertSessionHasErrors('reportable');

        $this->post(route('reports.store'), [
            'reportable_type' => 'post',
            'reportable_id' => 999999,
            'reason' => 'spam',
        ])->assertSessionHasErrors('reportable');
    }

    public function test_user_can_report_comment_and_user_and_forms_are_visible(): void
    {
        $commentId = DB::table('comments')->insertGetId([
            'post_id' => $this->post->id,
            'user_id' => $this->author->id,
            'message' => 'Комментарий для жалобы',
            'is_verified' => true,
            'status' => Comment::STATUS_PUBLISHED,
            'level' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->reporter)->get(route('posts.show', 'reportable-post'))
            ->assertOk()
            ->assertSee('Пожаловаться')
            ->assertSee('name="reportable_type" value="post"', false)
            ->assertSee('name="reportable_type" value="comment"', false)
            ->assertSee('name="reportable_id" value="' . $commentId . '"', false);

        $this->get(route('user.profile', ['username' => $this->author->username]))
            ->assertOk()
            ->assertSee('Пожаловаться')
            ->assertSee('name="reportable_type" value="user"', false);

        $this->post(route('reports.store'), [
            'reportable_type' => 'comment',
            'reportable_id' => $commentId,
            'reason' => 'insult',
            'description' => 'Грубый ответ',
        ])->assertSessionHasNoErrors();

        $this->post(route('reports.store'), [
            'reportable_type' => 'user',
            'reportable_id' => $this->author->id,
            'reason' => 'ad',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reports', 2);
    }

    public function test_report_throttling_limits_frequent_submissions(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($this->reporter)->post(route('reports.store'), [
                'reportable_type' => 'post',
                'reportable_id' => $this->post->id,
                'reason' => 'spam',
            ])->assertStatus(302);
        }

        $this->post(route('reports.store'), [
            'reportable_type' => 'post',
            'reportable_id' => $this->post->id,
            'reason' => 'spam',
        ])->assertStatus(429);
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
            'avatar' => '/avatar.png',
            'public' => true,
            'first_name' => $first,
            'last_name' => $last,
        ]);

        return User::findOrFail($id);
    }
}
