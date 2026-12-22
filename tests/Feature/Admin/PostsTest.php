<?php

namespace Tests\Feature\Admin;

use App\Car;
use App\Category;
use App\Post;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PostsTest extends TestCase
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

    public function test_posts_index_shows_real_posts_with_tabs_statuses_and_lifecycle_actions(): void
    {
        $this->travelTo(Carbon::parse('2026-12-21 10:00:00'));

        $orlov = $this->admin;
        $vetrova = $this->makeAuthor('a.vetrova', 'Алина', 'Ветрова');
        $plain = $this->makeAuthor('plainuser');

        $journal = Category::where('name', 'journal')->firstOrFail();
        $routes = Category::where('name', 'routes')->firstOrFail();
        $articles = Category::where('name', 'articles')->firstOrFail();

        $car = Car::forceCreate([
            'user_id' => $orlov->id,
            'make' => 'BMW',
            'model' => 'E46',
            'year' => 2003,
        ]);

        $published = Post::factory()->for($orlov)->create([
            'name' => 'BMW E46: на что смотреть',
            'title' => 'BMW E46: на что смотреть',
            'image_path' => '/images/admin/post-1.jpg',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-20 14:32:00'),
            'views' => 840,
            'comments_total' => 12,
            'car_id' => $car->id,
        ]);
        $published->categories()->attach($journal);

        $scheduled = Post::factory()->for($vetrova)->create([
            'name' => 'Первый сезон на MX-5',
            'title' => 'Первый сезон на MX-5',
            'image_path' => '/images/admin/post-4.jpg',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-22 11:00:00'),
            'views' => 0,
            'comments_total' => 0,
        ]);
        $scheduled->categories()->attach($journal);

        $draft = Post::factory()->for($vetrova)->create([
            'name' => 'На Алтай за неделю',
            'title' => 'На Алтай за неделю',
            'image_path' => '/images/admin/post-5.jpg',
            'is_published' => false,
            'date_published' => null,
            'views' => 0,
            'comments_total' => 0,
        ]);
        $draft->categories()->attach($routes);

        $archived = Post::factory()->for($orlov)->create([
            'name' => 'История Porsche 911',
            'title' => 'История Porsche 911',
            'image_path' => '/images/admin/post-8.jpg',
            'is_published' => false,
            'date_published' => null,
            'archived_at' => Carbon::parse('2026-12-18 09:30:00'),
            'views' => 2310,
            'comments_total' => 36,
        ]);
        $archived->categories()->attach($articles);

        Post::factory()->for($plain)->create([
            'name' => 'Заметка без профиля',
            'title' => 'Заметка без профиля',
            'image_path' => '',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-19 12:08:00'),
            'views' => 0,
            'comments_total' => 0,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.posts'));

        $response->assertOk()
            ->assertSee('Публикации')
            ->assertSee('Создать пост')
            ->assertSee('href="' . route('admin.posts.create') . '"', false)
            ->assertSee('admin-nav__link is-active', false)
            ->assertSee('href="' . route('admin.posts') . '"', false)
            ->assertSee('Публикация')
            ->assertSee('Автор')
            ->assertSee('Статус')
            ->assertSee('Дата')
            ->assertSee('aria-label="Просмотры"', false)
            ->assertSee('aria-label="Комментарии"', false)
            ->assertSee('data-admin-check-all', false)
            ->assertSee('data-admin-row-check', false)
            ->assertSee('aria-disabled="true"', false)
            ->assertSee('Поиск по названию')
            ->assertSee('Все типы')
            ->assertSee('Все авторы')
            ->assertSee('За всё время')
            ->assertSee('Фильтры')
            ->assertSee('BMW E46: на что смотреть')
            ->assertSee('Михаил Орлов')
            ->assertSee('Бортжурнал')
            ->assertSee('Опубликовано')
            ->assertSee('20 дек 2026')
            ->assertSee('14:32')
            ->assertSee('840')
            ->assertSee('12')
            ->assertSee('Первый сезон на MX-5')
            ->assertSee('Запланировано')
            ->assertSee('На Алтай за неделю')
            ->assertSee('Черновик')
            ->assertSee('Маршрут')
            ->assertSee('История Porsche 911')
            ->assertSee('В архиве')
            ->assertSee('Статья')
            ->assertSee('2 310')
            ->assertSee('36')
            ->assertSee('plainuser')
            ->assertSee('images/admin/post-1.jpg', false)
            ->assertSee('images/admin/post-8.jpg', false)
            ->assertSee('1–5 из 5')
            ->assertSee('href="' . route('admin.posts.edit', ['id' => $published->id]) . '"', false)
            ->assertSee('href="' . route('admin.posts.show', ['id' => $published->id]) . '"', false)
            ->assertSee('aria-label="Редактировать публикацию BMW E46: на что смотреть"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('action="' . route('admin.posts.unpublish', ['id' => $published->id]) . '"', false)
            ->assertSee('action="' . route('admin.posts.archive', ['id' => $published->id]) . '"', false)
            ->assertSee('action="' . route('admin.posts.publish', ['id' => $draft->id]) . '"', false)
            ->assertSee('action="' . route('admin.posts.restore', ['id' => $archived->id]) . '"', false)
            ->assertSee('Снять с публикации')
            ->assertSee('Опубликовать')
            ->assertSee('В архив')
            ->assertSee('Восстановить')
            ->assertSee('Просмотр');

        $response->assertViewHas('tabs', function (array $tabs): bool {
            $byLabel = collect($tabs)->keyBy('label');

            return $byLabel['Все']['count'] === 5
                && $byLabel['Все']['active'] === true
                && $byLabel['Все']['href'] === route('admin.posts')
                && $byLabel['Опубликовано']['count'] === 2
                && $byLabel['На проверке']['count'] === 0
                && $byLabel['Черновики']['count'] === 1
                && $byLabel['Запланировано']['count'] === 1
                && $byLabel['Архив']['count'] === 1
                && $byLabel['Опубликовано']['href'] === route('admin.posts', ['status' => 'published'])
                && $byLabel['Черновики']['href'] === route('admin.posts', ['status' => 'draft'])
                && $byLabel['Запланировано']['href'] === route('admin.posts', ['status' => 'scheduled'])
                && $byLabel['Архив']['href'] === route('admin.posts', ['status' => 'archive'])
                && !empty($byLabel['На проверке']['disabled']);
        });
    }

    public function test_posts_tabs_filter_the_list_by_status(): void
    {
        $this->travelTo(Carbon::parse('2026-12-21 10:00:00'));

        $published = Post::factory()->for($this->admin)->create([
            'name' => 'Опубликованная запись',
            'title' => 'Опубликованная запись',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-20 14:32:00'),
        ]);
        $draft = Post::factory()->for($this->admin)->create([
            'name' => 'Черновик записи',
            'title' => 'Черновик записи',
            'is_published' => false,
            'date_published' => null,
        ]);
        $scheduled = Post::factory()->for($this->admin)->create([
            'name' => 'Запланированная запись',
            'title' => 'Запланированная запись',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-25 11:00:00'),
        ]);
        $archived = Post::factory()->for($this->admin)->create([
            'name' => 'Архивная запись',
            'title' => 'Архивная запись',
            'is_published' => false,
            'date_published' => null,
            'archived_at' => Carbon::parse('2026-12-18 09:30:00'),
        ]);

        $this->actingAs($this->admin)->get(route('admin.posts', ['status' => 'published']))
            ->assertOk()
            ->assertSee('Опубликованная запись')
            ->assertDontSee('Черновик записи')
            ->assertDontSee('Запланированная запись')
            ->assertDontSee('Архивная запись')
            ->assertSee('1–1 из 1');

        $this->get(route('admin.posts', ['status' => 'draft']))
            ->assertOk()
            ->assertSee('Черновик записи')
            ->assertDontSee('Опубликованная запись')
            ->assertSee('1–1 из 1');

        $this->get(route('admin.posts', ['status' => 'scheduled']))
            ->assertOk()
            ->assertSee('Запланированная запись')
            ->assertDontSee('Черновик записи');

        $this->get(route('admin.posts', ['status' => 'archive']))
            ->assertOk()
            ->assertSee('Архивная запись')
            ->assertDontSee('Опубликованная запись');
    }

    public function test_posts_index_uses_fallback_preview_and_comments_count(): void
    {
        $this->travelTo(Carbon::parse('2026-12-21 10:00:00'));

        $author = $this->makeAuthor('a.sokolov', 'Антон', 'Соколов');
        $post = Post::factory()->for($author)->create([
            'name' => 'Выбор зимних шин',
            'title' => 'Выбор зимних шин',
            'image_path' => '',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-20 12:15:00'),
            'views' => 512,
            'comments_total' => 0,
        ]);

        DB::table('comments')->insert([
            'user_id' => $this->admin->id,
            'post_id' => $post->id,
            'message' => 'Полезная статья',
            'is_verified' => true,
            'level' => 0,
            'parent_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->admin)->get(route('admin.posts'))
            ->assertOk()
            ->assertSee('Выбор зимних шин')
            ->assertSee('Антон Соколов')
            ->assertSee('images/admin/post-placeholder.svg', false)
            ->assertDontSee('images/admin/post-1.jpg', false)
            ->assertSee('512')
            ->assertSee('1–1 из 1');
    }

    public function test_posts_pagination_keeps_drafts_and_links_back_to_the_first_page(): void
    {
        config(['pagination.postsPerPage' => 1]);

        foreach (['First draft', 'Second draft'] as $name) {
            Post::factory()->for($this->admin)->create([
                'name' => $name,
                'title' => $name,
                'is_published' => false,
                'date_published' => null,
            ]);
        }

        $this->actingAs($this->admin)->get(route('admin.posts'))
            ->assertOk()
            ->assertSee('Second draft')
            ->assertDontSee('First draft')
            ->assertSee('1–1 из 2')
            ->assertSee('href="' . route('admin.posts.paginate', ['id' => 2]) . '"', false);

        $this->get(route('admin.posts.paginate', ['id' => 2]))
            ->assertOk()
            ->assertSee('First draft')
            ->assertDontSee('Second draft')
            ->assertSee('2–2 из 2')
            ->assertSee('href="' . route('admin.posts') . '" rel="prev"', false);

        $this->get(route('admin.posts.paginate', ['id' => 3]))->assertNotFound();
    }

    private function makeAuthor(string $username, ?string $firstName = null, ?string $lastName = null): User
    {
        $user = User::factory()->create([
            'username' => $username,
            'email' => $username . '@example.test',
            'email_verified_at' => now(),
        ]);

        if ($firstName !== null) {
            DB::table('profiles')->insert([
                'user_id' => $user->id,
                'avatar' => '/images/admin/avatar-orlov.jpg',
                'public' => true,
                'first_name' => $firstName,
                'last_name' => $lastName,
            ]);
        }

        return $user;
    }
}
