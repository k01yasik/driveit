<?php

namespace Tests\Feature\Admin;

use App\Category;
use App\Post;
use App\PostRoute;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoutesCharacteristicsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $author;
    private Category $routes;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-22 12:00:00');
        (new \SeoTableSeeder())->run();

        $this->routes = Category::where('name', 'routes')->firstOrFail();

        $this->admin = $this->makeUser('m.orlov', 'Михаил', 'Орлов');
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->author = $this->makeUser('a.vetrova', 'Алина', 'Ветрова');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_admin_routes_list_shows_characteristics_and_filters(): void
    {
        $karelia = $this->makeRoutePost('По Карелии', $this->admin, [
            'start_location' => 'Петрозаводск',
            'end_location' => 'Мурманск',
            'distance_km' => 1250,
            'duration_minutes' => 330,
            'region' => 'Карелия',
            'road_type' => 'asphalt',
            'coordinates' => '61.79,34.39;68.97,33.07',
        ]);
        $this->makeRoutePost('Чуйский тракт', $this->author, [
            'start_location' => 'Новосибирск',
            'end_location' => 'Ташанта',
            'distance_km' => 950,
            'duration_minutes' => 900,
            'region' => 'Алтай',
            'road_type' => 'mixed',
        ]);
        $pending = Post::factory()->for($this->author)->create([
            'name' => 'Новый маршрут',
            'title' => 'Новый маршрут',
            'is_published' => true,
            'date_published' => now()->subHour(),
            'moderation_status' => Post::MODERATION_PENDING,
        ]);
        $pending->categories()->attach($this->routes);

        $response = $this->actingAs($this->admin)->get(route('admin.routes'));
        $response->assertOk()
            ->assertSee('Петрозаводск — Мурманск')
            ->assertSee('1 250 км')
            ->assertSee('5 ч 30 мин')
            ->assertSee('Карелия')
            ->assertSee('Асфальт')
            ->assertViewHas('tabs', function (array $tabs): bool {
                $byLabel = collect($tabs)->keyBy('label');

                return $byLabel['На проверке']['count'] === 1
                    && $byLabel['На проверке']['href'] === route('admin.routes', ['moderation' => 'pending'])
                    && empty($byLabel['На проверке']['disabled']);
            });

        $this->get(route('admin.routes', ['region' => 'Алтай']))
            ->assertOk()
            ->assertSee('Чуйский тракт')
            ->assertDontSee('По Карелии');

        $this->get(route('admin.routes', ['road_type' => 'asphalt']))
            ->assertOk()
            ->assertSee('По Карелии')
            ->assertDontSee('Чуйский тракт');

        $this->get(route('admin.routes', ['distance' => '800+']))
            ->assertOk()
            ->assertSee('По Карелии')
            ->assertSee('Чуйский тракт');

        $this->get(route('admin.routes', ['distance' => '0-200']))
            ->assertOk()
            ->assertDontSee('По Карелии')
            ->assertSee('Маршрутов пока нет');

        $this->get(route('admin.routes', ['moderation' => 'pending']))
            ->assertOk()
            ->assertSee('Новый маршрут')
            ->assertDontSee('По Карелии');

        $this->get(route('admin.routes', ['q' => 'Петрозаводск']))
            ->assertOk()
            ->assertSee('По Карелии')
            ->assertDontSee('Чуйский тракт');
    }

    public function test_admin_can_edit_route_characteristics(): void
    {
        $post = $this->makeRoutePost('По Карелии', $this->author, []);

        $this->actingAs($this->admin)->get(route('admin.routes.edit', ['id' => $post->id]))
            ->assertOk()
            ->assertSee('Характеристики маршрута')
            ->assertSee('name="start_location"', false)
            ->assertSee('name="end_location"', false)
            ->assertSee('name="distance_km"', false)
            ->assertSee('name="duration_minutes"', false)
            ->assertSee('name="region"', false)
            ->assertSee('name="road_type"', false)
            ->assertSee('name="coordinates"', false);

        $this->post(route('admin.routes.update', ['id' => $post->id]), [
            'start_location' => 'Москва',
            'end_location' => 'Казань',
            'distance_km' => 820,
            'duration_minutes' => 600,
            'region' => 'Поволжье',
            'road_type' => 'asphalt',
            'coordinates' => '55.75,37.62;55.79,49.12',
        ])->assertRedirect(route('admin.routes.edit', ['id' => $post->id]))->assertSessionHasNoErrors();

        $route = PostRoute::where('post_id', $post->id)->firstOrFail();
        $this->assertSame('Москва', $route->start_location);
        $this->assertSame('Казань', $route->end_location);
        $this->assertSame(820, $route->distance_km);
        $this->assertSame(600, $route->duration_minutes);
        $this->assertSame('Поволжье', $route->region);
        $this->assertSame('asphalt', $route->road_type);
        $this->assertSame('55.75,37.62;55.79,49.12', $route->coordinates);

        $this->post(route('admin.routes.update', ['id' => $post->id]), [
            'start_location' => '',
            'end_location' => '',
            'distance_km' => -5,
            'duration_minutes' => -1,
            'road_type' => 'teleport',
        ])->assertSessionHasErrors(['distance_km', 'duration_minutes', 'road_type']);

        $this->flushSession();
        $this->get(route('admin.routes.edit', ['id' => $post->id]))
            ->assertOk()
            ->assertSee('value="Москва"', false)
            ->assertSee('value="Поволжье"', false);

        $this->get(route('admin.routes.edit', ['id' => 999999]))->assertNotFound();
    }

    public function test_author_can_fill_route_characteristics_and_public_page_shows_them(): void
    {
        $data = [
            'name' => 'Маршрут по Карелии',
            'body' => '<p>Подробный рассказ о поездке по Карелии: дороги, остановки, ночёвки и советы водителям на каждый день пути.</p>',
            'caption' => '<p>Анонс маршрута</p>',
            'category' => $this->routes->id,
            'image_path' => 'https://example.com/karelia.jpg',
            'publication' => 'now',
            'start_location' => 'Петрозаводск',
            'end_location' => 'Мурманск',
            'distance_km' => 1250,
            'duration_minutes' => 330,
            'region' => 'Карелия',
            'road_type' => 'asphalt',
            'coordinates' => '61.79,34.39;68.97,33.07',
        ];

        $this->actingAs($this->author)->get(route('user.posts.create', $this->author->username))
            ->assertOk()
            ->assertSee('Характеристики маршрута')
            ->assertSee('name="start_location"', false)
            ->assertSee('name="distance_km"', false)
            ->assertSee('name="road_type"', false);

        $this->post(route('user.posts.store', $this->author->username), $data)->assertRedirect()->assertSessionHasNoErrors();

        $post = Post::where('name', 'Маршрут по Карелии')->firstOrFail();
        $route = PostRoute::where('post_id', $post->id)->firstOrFail();
        $this->assertSame('Петрозаводск', $route->start_location);
        $this->assertSame('Мурманск', $route->end_location);
        $this->assertSame(1250, $route->distance_km);
        $this->assertSame(330, $route->duration_minutes);
        $this->assertSame('Карелия', $route->region);
        $this->assertSame('asphalt', $route->road_type);

        $this->get(route('posts.show', $post->slug))
            ->assertOk()
            ->assertSee('Характеристики маршрута')
            ->assertSee('Петрозаводск — Мурманск')
            ->assertSee('1 250 км')
            ->assertSee('5 ч 30 мин')
            ->assertSee('Карелия')
            ->assertSee('Асфальт');

        $this->get(route('category.show', ['category' => 'routes']))
            ->assertOk()
            ->assertSee('Маршрут по Карелии')
            ->assertSee('Петрозаводск — Мурманск')
            ->assertSee('1 250 км');

        $this->actingAs($this->author)->get(route('user.posts.edit', [$this->author->username, $post]))
            ->assertOk()
            ->assertSee('value="Петрозаводск"', false)
            ->assertSee('value="1250"', false);

        $update = array_replace($data, [
            'distance_km' => 1300,
            'duration_minutes' => 360,
            'road_type' => 'gravel',
        ]);
        $this->put(route('user.posts.update', [$this->author->username, $post]), $update)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $route->refresh();
        $this->assertSame(1300, $route->distance_km);
        $this->assertSame('gravel', $route->road_type);

        $this->put(route('user.posts.update', [$this->author->username, $post]), array_replace($data, [
            'distance_km' => 'много',
            'road_type' => 'space',
        ]))->assertSessionHasErrors(['distance_km', 'road_type']);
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

    /**
     * @param array<string, mixed> $routeFields
     */
    private function makeRoutePost(string $name, User $author, array $routeFields): Post
    {
        $post = Post::factory()->for($author)->create([
            'name' => $name,
            'title' => $name,
            'slug' => 'route-' . md5($name),
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);
        $post->categories()->attach($this->routes);

        if ($routeFields !== []) {
            PostRoute::create(['post_id' => $post->id] + $routeFields);
        }

        return $post;
    }
}
