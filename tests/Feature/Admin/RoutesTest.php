<?php

namespace Tests\Feature\Admin;

use App\Category;
use App\Post;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoutesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-21 10:00:00');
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

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_routes_index_renders_real_posts_from_routes_category(): void
    {
        $routes = Category::where('name', 'routes')->firstOrFail();
        $articles = Category::where('name', 'articles')->firstOrFail();

        $published = Post::factory()->for($this->admin)->create([
            'name' => 'По Карелии',
            'title' => 'По Карелии',
            'image_path' => '/images/admin/route-1.jpg',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-20 12:00:00'),
            'updated_at' => Carbon::parse('2026-12-20 12:00:00'),
        ]);
        $published->categories()->attach($routes);

        $draft = Post::factory()->for($this->admin)->create([
            'name' => 'Золотое кольцо',
            'title' => 'Золотое кольцо',
            'image_path' => '',
            'is_published' => false,
            'date_published' => null,
            'updated_at' => Carbon::parse('2026-12-18 09:00:00'),
        ]);
        $draft->categories()->attach($routes);

        $archived = Post::factory()->for($this->admin)->create([
            'name' => 'Балтийский берег',
            'title' => 'Балтийский берег',
            'is_published' => false,
            'date_published' => null,
            'archived_at' => Carbon::parse('2026-12-12 09:00:00'),
        ]);
        $archived->categories()->attach($routes);

        $article = Post::factory()->for($this->admin)->create([
            'name' => 'Не маршрут',
            'title' => 'Не маршрут',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-19 12:00:00'),
        ]);
        $article->categories()->attach($articles);

        $response = $this->actingAs($this->admin)->get(route('admin.routes'));

        $response->assertOk()
            ->assertSee('Маршруты')
            ->assertSee('Поиск по названию или городу')
            ->assertSee('Все регионы')
            ->assertSee('Маршрут')
            ->assertSee('Автор')
            ->assertSee('Длина')
            ->assertSee('В пути')
            ->assertSee('Обновлён')
            ->assertSee('Статус')
            ->assertSee('По Карелии')
            ->assertSee('Михаил Орлов')
            ->assertSee('Опубликовано')
            ->assertSee('20 дек 2026')
            ->assertSee('Золотое кольцо')
            ->assertSee('Черновик')
            ->assertSee('Балтийский берег')
            ->assertSee('В архиве')
            ->assertSee('images/admin/route-1.jpg', false)
            ->assertSee('images/admin/post-placeholder.svg', false)
            ->assertDontSee('Чуйский тракт')
            ->assertDontSee('Не маршрут')
            ->assertDontSee('1–8 из 64')
            ->assertSee('1–3 из 3');

        $response->assertViewHas('routes', function ($routes): bool {
            $byName = collect($routes->items())->keyBy('name');

            return count($routes->items()) === 3
                && $byName['По Карелии']['status'] === 'Опубликовано'
                && $byName['По Карелии']['length'] === '—'
                && $byName['По Карелии']['cities'] === '—'
                && $byName['По Карелии']['updated'] === '20 дек 2026'
                && $byName['Золотое кольцо']['status'] === 'Черновик'
                && $byName['Балтийский берег']['status'] === 'В архиве';
        });

        $response->assertViewHas('tabs', function (array $tabs): bool {
            $byLabel = collect($tabs)->keyBy('label');

            return $byLabel['Все']['count'] === 3
                && $byLabel['Все']['active'] === true
                && $byLabel['Опубликовано']['count'] === 1
                && $byLabel['Опубликовано']['href'] === route('admin.routes', ['status' => 'published'])
                && $byLabel['На проверке']['count'] === 0
                && $byLabel['На проверке']['href'] === route('admin.routes', ['moderation' => 'pending'])
                && empty($byLabel['На проверке']['disabled'])
                && $byLabel['Черновики']['count'] === 1
                && $byLabel['Черновики']['href'] === route('admin.routes', ['status' => 'draft'])
                && $byLabel['В архиве']['count'] === 1
                && $byLabel['В архиве']['href'] === route('admin.routes', ['status' => 'archive']);
        });
    }

    public function test_routes_search_sorting_and_pagination_keeps_filters(): void
    {
        $routes = Category::where('name', 'routes')->firstOrFail();

        $karelia = Post::factory()->for($this->admin)->create([
            'name' => 'По Карелии',
            'title' => 'По Карелии',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-18 12:00:00'),
            'updated_at' => Carbon::parse('2026-12-18 12:00:00'),
        ]);
        $karelia->categories()->attach($routes);

        $gold = Post::factory()->for($this->admin)->create([
            'name' => 'Золотое кольцо',
            'title' => 'Золотое кольцо',
            'is_published' => false,
            'date_published' => null,
            'updated_at' => Carbon::parse('2026-12-19 12:00:00'),
        ]);
        $gold->categories()->attach($routes);

        $chuk = Post::factory()->for($this->admin)->create([
            'name' => 'Чуйский тракт',
            'title' => 'Чуйский тракт',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-17 12:00:00'),
            'updated_at' => Carbon::parse('2026-12-20 12:00:00'),
        ]);
        $chuk->categories()->attach($routes);

        $this->actingAs($this->admin)->get(route('admin.routes', ['q' => 'Карелии']))
            ->assertOk()
            ->assertSee('По Карелии')
            ->assertDontSee('Чуйский тракт')
            ->assertDontSee('Золотое кольцо');

        $this->get(route('admin.routes', ['sort' => 'updated_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Чуйский тракт', 'Золотое кольцо', 'По Карелии']);

        $this->get(route('admin.routes', ['sort' => 'updated_asc']))
            ->assertOk()
            ->assertSeeInOrder(['По Карелии', 'Золотое кольцо', 'Чуйский тракт']);

        $response = $this->get(route('admin.routes', ['status' => 'published', 'q' => 'тракт']));
        $response->assertOk()
            ->assertSee('Чуйский тракт')
            ->assertDontSee('По Карелии')
            ->assertViewHas('pageUrlPattern', fn (string $pattern): bool => str_contains($pattern, 'q=' . rawurlencode('тракт'))
                && str_contains($pattern, 'status=published')
                && str_contains($pattern, 'page={page}'));

        $this->get(route('admin.routes'))
            ->assertOk()
            ->assertSee('name="q"', false)
            ->assertSee('Все регионы')
            ->assertSee('Расстояние')
            ->assertSee('Тип дороги');
    }

    public function test_routes_tabs_filter_by_status_and_show_empty_state(): void
    {
        $routes = Category::where('name', 'routes')->firstOrFail();

        $this->actingAs($this->admin)->get(route('admin.routes'))
            ->assertOk()
            ->assertSee('Маршрутов пока нет');

        $published = Post::factory()->for($this->admin)->create([
            'name' => 'По Карелии',
            'title' => 'По Карелии',
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-20 12:00:00'),
        ]);
        $published->categories()->attach($routes);

        $draft = Post::factory()->for($this->admin)->create([
            'name' => 'Золотое кольцо',
            'title' => 'Золотое кольцо',
            'is_published' => false,
            'date_published' => null,
        ]);
        $draft->categories()->attach($routes);

        $this->actingAs($this->admin)->get(route('admin.routes', ['status' => 'published']))
            ->assertOk()
            ->assertSee('По Карелии')
            ->assertDontSee('Золотое кольцо');

        $this->actingAs($this->admin)->get(route('admin.routes', ['status' => 'draft']))
            ->assertOk()
            ->assertSee('Золотое кольцо')
            ->assertDontSee('По Карелии');
    }
}
