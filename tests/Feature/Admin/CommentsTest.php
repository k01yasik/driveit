<?php

namespace Tests\Feature\Admin;

use App\Comment;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CommentsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $author;
    private User $secondAuthor;
    private int $postId;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();

        $this->admin = $this->makeUser('m.orlov', 'Михаил', 'Орлов', 'orlov@example.com', true);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));

        $this->author = $this->makeUser('p.morozov', 'Павел', 'Морозов', 'pavel@example.com', true);
        $this->secondAuthor = $this->makeUser('a.vetrova', 'Алина', 'Ветрова', 'alina@example.com', true);
        $this->postId = $this->insertPost('bmw-e46', 'BMW E46: на что смотреть');
    }

    public function test_comments_index_renders_real_rows_tabs_and_moderation_controls(): void
    {
        $published = $this->seedComment('Опубликованный текст для списка', true, $this->author, '2026-12-20 14:26:00');
        $pending = $this->seedComment('Текст на проверке', false, $this->secondAuthor, '2026-12-20 14:40:00');

        $response = $this->actingAs($this->admin)->get(route('admin.comments'));

        $response->assertOk()
            ->assertSee('admin-nav__link is-active', false)
            ->assertSee('Комментарии')
            ->assertSee('Настройки модерации')
            ->assertSee(route('admin.settings.moderation'))
            ->assertSee('admin-table--detailed', false)
            ->assertSee('<table', false)
            ->assertSee('<thead', false)
            ->assertSee('Опубликованный текст для списка')
            ->assertSee('Текст на проверке')
            ->assertSee('Павел Морозов')
            ->assertSee('Алина Ветрова')
            ->assertSee('BMW E46: на что смотреть')
            ->assertSee('Опубликовано')
            ->assertSee('На проверке')
            ->assertSee('20 дек 2026')
            ->assertSee('14:40')
            ->assertSee('Все')
            ->assertSee('Скрытые')
            ->assertSee('Спам')
            ->assertSee(route('admin.comments.unpublished'));

        // Модерация: кнопка переключает статус через publish-comment.ts по data-id и классу svg.
        $response->assertSee('comment-publish-button', false)
            ->assertSee('data-id="' . $pending->id . '"', false)
            ->assertSee('data-id="' . $published->id . '"', false)
            ->assertSee('comment-publish-svg', false)
            ->assertSee('comment-unpublish-svg', false)
            ->assertSee('aria-label="Одобрить комментарий"', false)
            ->assertSee('aria-label="Редактировать комментарий"', false)
            ->assertSee(route('admin.comment.edit', $pending))
            ->assertSee(route('admin.comment.edit', $published))
            ->assertSee('Открыть публикацию')
            ->assertSee(route('posts.show', 'bmw-e46'));
    }

    public function test_comments_tabs_use_real_counts(): void
    {
        $this->seedComment('Первая публикация', true, $this->author, '2026-12-20 12:00:00');
        $this->seedComment('Вторая публикация', true, $this->author, '2026-12-20 12:05:00');
        $this->seedComment('Ожидает проверки', false, $this->secondAuthor, '2026-12-20 12:10:00');

        $response = $this->actingAs($this->admin)->get(route('admin.comments'));

        $response->assertOk()
            ->assertViewHas('unpublish_comments_count', 1)
            ->assertSee('<span class="admin-tabs__count">3</span>', false)
            ->assertSee('<span class="admin-tabs__count">2</span>', false)
            ->assertSee('<span class="admin-tabs__count">1</span>', false);
    }

    public function test_comments_published_tab_shows_only_published_comments(): void
    {
        $this->seedComment('Опубликованный комментарий', true, $this->author, '2026-12-20 12:00:00');
        $this->seedComment('Комментарий на проверке', false, $this->secondAuthor, '2026-12-20 12:10:00');

        $response = $this->actingAs($this->admin)->get(route('admin.comments.published'));

        $response->assertOk()
            ->assertSee('Опубликованный комментарий')
            ->assertDontSee('Комментарий на проверке')
            ->assertSeeInOrder([
                'href="' . route('admin.comments.published') . '"',
                'admin-tabs__item is-active',
            ], false)
            ->assertSee('1–1 из 1');

        $this->actingAs($this->admin)->get(route('admin.comments'))
            ->assertOk()
            ->assertSee('href="' . route('admin.comments.published') . '"', false);
    }

    public function test_comments_index_paginates_and_keeps_prev_link_on_first_page(): void
    {
        config(['pagination.comments_per_page' => 1]);
        $this->seedComment('Комментарий на второй странице', true, $this->author, '2026-12-20 12:00:00');
        $this->seedComment('Комментарий на первой странице', true, $this->secondAuthor, '2026-12-20 13:00:00');

        $this->actingAs($this->admin)->get(route('admin.comments'))
            ->assertOk()
            ->assertSee('Комментарий на первой странице')
            ->assertDontSee('Комментарий на второй странице')
            ->assertSee('1–1 из 2')
            ->assertSee(route('admin.comments.paginate', 2));

        $this->get(route('admin.comments.paginate', 2))
            ->assertOk()
            ->assertSee('Комментарий на второй странице')
            ->assertDontSee('Комментарий на первой странице')
            ->assertSee('href="' . route('admin.comments') . '" rel="prev"', false);
    }

    public function test_unpublished_page_shows_only_pending_comments_and_activates_tab(): void
    {
        $pending = $this->seedComment('Комментарий ждёт модерации', false, $this->author, '2026-12-20 14:40:00');
        $this->seedComment('Уже опубликованный комментарий', true, $this->secondAuthor, '2026-12-20 13:00:00');

        $response = $this->actingAs($this->admin)->get(route('admin.comments.unpublished'));

        $response->assertOk()
            ->assertViewHas('unpublish_comments_count', 1)
            ->assertSee('Комментарий ждёт модерации')
            ->assertDontSee('Уже опубликованный комментарий')
            ->assertSee('admin-nav__link is-active', false)
            ->assertSeeInOrder([
                'href="' . route('admin.comments.unpublished') . '"',
                'admin-tabs__item is-active',
            ], false)
            ->assertSee('data-id="' . $pending->id . '"', false)
            ->assertSee('aria-label="Одобрить комментарий"', false)
            ->assertSee('comment-publish-svg', false)
            ->assertSee('20 дек 2026');
    }

    public function test_unpublished_page_handles_empty_queue(): void
    {
        $this->seedComment('Есть только опубликованный', true, $this->author, '2026-12-20 12:00:00');

        $this->actingAs($this->admin)->get(route('admin.comments.unpublished'))
            ->assertOk()
            ->assertSee('На проверке пока нет комментариев');
    }

    public function test_comments_search_and_filters_by_post_and_period(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-20 15:00:00');

        try {
            $secondPostId = $this->insertPost('karelia', 'По Карелии');

            $this->seedComment('Какой расход топлива?', true, $this->author, '2026-12-20 12:00:00');
            DB::table('comments')->insert([
                'post_id' => $secondPostId,
                'user_id' => $this->secondAuthor->id,
                'message' => 'Спасибо за маршрут!',
                'is_verified' => true,
                'level' => 0,
                'parent_id' => null,
                'created_at' => '2026-12-20 13:00:00',
                'updated_at' => '2026-12-20 13:00:00',
            ]);
            $this->seedComment('Старый комментарий', true, $this->author, '2026-11-01 12:00:00');

            $this->actingAs($this->admin)->get(route('admin.comments', ['q' => 'расход']))
                ->assertOk()
                ->assertSee('Какой расход топлива?')
                ->assertDontSee('Спасибо за маршрут!')
                ->assertDontSee('Старый комментарий');

            $this->get(route('admin.comments', ['q' => 'Ветрова']))
                ->assertOk()
                ->assertSee('Спасибо за маршрут!')
                ->assertDontSee('Какой расход топлива?');

            $this->get(route('admin.comments', ['post' => $secondPostId]))
                ->assertOk()
                ->assertSee('Спасибо за маршрут!')
                ->assertDontSee('Какой расход топлива?')
                ->assertDontSee('Старый комментарий');

            $this->get(route('admin.comments', ['period' => '7']))
                ->assertOk()
                ->assertSee('Какой расход топлива?')
                ->assertSee('Спасибо за маршрут!')
                ->assertDontSee('Старый комментарий');

            $this->get(route('admin.comments', ['q' => 'расход', 'post' => $secondPostId]))
                ->assertOk()
                ->assertDontSee('Какой расход топлива?');
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }

    public function test_comments_sorting_and_unpublished_pagination_keeps_filters(): void
    {
        config(['pagination.comments_per_page' => 1]);
        \Illuminate\Support\Carbon::setTestNow('2026-12-20 15:00:00');

        try {
            $this->seedComment('Ждёт ответа один', false, $this->author, '2026-12-20 12:00:00');
            $this->seedComment('Ждёт ответа два', false, $this->secondAuthor, '2026-12-20 13:00:00');

            $response = $this->actingAs($this->admin)->get(route('admin.comments.unpublished', [
                'q' => 'Ждёт',
                'sort' => 'date_asc',
            ]));

            $response->assertOk()
                ->assertSee('Ждёт ответа один')
                ->assertDontSee('Ждёт ответа два')
                ->assertSee('1–1 из 2')
                ->assertSee(
                    route('admin.comments.unpublished') . '?q=' . rawurlencode('Ждёт') . '&amp;sort=date_asc&amp;page=2',
                    false
                );

            $this->get(route('admin.comments.unpublished', [
                'q' => 'Ждёт',
                'sort' => 'date_asc',
                'page' => 2,
            ]))
                ->assertOk()
                ->assertSee('Ждёт ответа два')
                ->assertDontSee('Ждёт ответа один')
                ->assertSee('2–2 из 2');

            $this->get(route('admin.comments', ['sort' => 'date_asc']))
                ->assertOk()
                ->assertSee('Ждёт ответа один')
                ->assertDontSee('Ждёт ответа два');

            $this->get(route('admin.comments.paginate', ['id' => 2, 'sort' => 'date_asc']))
                ->assertOk()
                ->assertSee('Ждёт ответа два');
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }

    public function test_comments_bulk_publish_and_unpublish(): void
    {
        $first = $this->seedComment('Первый на проверке', false, $this->author, '2026-12-20 12:00:00');
        $second = $this->seedComment('Второй на проверке', false, $this->secondAuthor, '2026-12-20 12:05:00');
        $published = $this->seedComment('Уже опубликован', true, $this->author, '2026-12-20 12:10:00');

        $this->actingAs($this->admin)
            ->from(route('admin.comments.unpublished'))
            ->post(route('admin.comments.bulk'), [
                'ids' => [$first->id, $second->id],
                'action' => 'publish',
            ])
            ->assertRedirect(route('admin.comments.unpublished'))
            ->assertSessionHas('admin_status');

        $this->assertTrue((bool) $first->fresh()->is_verified);
        $this->assertTrue((bool) $second->fresh()->is_verified);
        $this->assertTrue((bool) $published->fresh()->is_verified);

        $this->post(route('admin.comments.bulk'), [
            'ids' => [$published->id],
            'action' => 'unpublish',
        ])->assertRedirect();

        $this->assertFalse((bool) $published->fresh()->is_verified);
        $this->assertTrue((bool) $first->fresh()->is_verified);

        $this->post(route('admin.comments.bulk'), [
            'ids' => [],
            'action' => 'publish',
        ])->assertSessionHasErrors('ids');

        $this->post(route('admin.comments.bulk'), [
            'ids' => [$first->id],
            'action' => 'destroy',
        ])->assertSessionHasErrors('action');
    }

    private function makeUser(string $username, string $first, string $last, string $email, bool $verified): User
    {
        $id = DB::table('users')->insertGetId([
            'username' => $username,
            'email' => $email,
            'email_verified_at' => $verified ? now() : null,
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

    private function insertPost(string $slug, string $title): int
    {
        return DB::table('posts')->insertGetId([
            'slug' => $slug,
            'title' => $title,
            'name' => $title,
            'description' => '',
            'caption' => '',
            'body' => '',
            'image_path' => '',
            'is_published' => true,
            'views' => 0,
            'date_published' => now()->subDay(),
            'user_id' => $this->author->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function seedComment(string $text, bool $published, User $author, string $createdAt): Comment
    {
        $id = DB::table('comments')->insertGetId([
            'post_id' => $this->postId,
            'user_id' => $author->id,
            'message' => $text,
            'is_verified' => $published,
            'level' => 0,
            'parent_id' => null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        return Comment::findOrFail($id);
    }
}
