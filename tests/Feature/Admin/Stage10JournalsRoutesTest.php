<?php

namespace Tests\Feature\Admin;

use App\Car;
use App\Category;
use App\Post;
use App\PostRoute;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Stage10JournalsRoutesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-21 10:00:00');
        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'stage10.admin',
            'email' => 'stage10@example.com',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeCar(string $status = Car::JOURNAL_ACTIVE): Car
    {
        return Car::query()->create([
            'user_id' => $this->admin->id,
            'make' => 'Volvo',
            'model' => 'XC70',
            'year' => 2019,
            'journal_status' => $status,
            'odometer_km' => 120000,
        ]);
    }

    public function test_public_journal_page_shows_active_journal_and_hides_pending(): void
    {
        $car = $this->makeCar();
        $post = Post::factory()->for($this->admin)->create([
            'car_id' => $car->id,
            'name' => 'Замена масла',
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);

        $this->get(route('journals.show', ['car' => $car->id]))
            ->assertOk()
            ->assertSee('Volvo')
            ->assertSee('Замена масла');

        $pending = $this->makeCar(Car::JOURNAL_PENDING);
        $this->get(route('journals.show', ['car' => $pending->id]))->assertNotFound();
    }

    public function test_pending_journal_posts_are_hidden_from_public_queries(): void
    {
        $pendingCar = $this->makeCar(Car::JOURNAL_PENDING);
        $post = Post::factory()->for($this->admin)->create([
            'car_id' => $pendingCar->id,
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);

        $this->assertFalse(Post::query()->published()->whereKey($post->id)->exists());
        $this->get(route('posts.show', ['slug' => $post->slug]))->assertNotFound();
    }

    public function test_admin_can_create_route_with_characteristics(): void
    {
        $routes = Category::where('name', 'routes')->firstOrFail();

        $this->actingAs($this->admin)->get(route('admin.routes.create'))
            ->assertOk()
            ->assertSee('name="start_location"', false)
            ->assertSee('name="coordinates"', false);

        $this->actingAs($this->admin)->post(route('admin.routes.store'), [
            'name' => 'Тестовый маршрут',
            'caption' => 'Анонс маршрута для теста',
            'body' => '<p>' . str_repeat('Подробное описание маршрута по Поволжью. ', 8) . '</p>',
            'category' => $routes->id,
            'publication' => 'keep',
            'start_location' => 'Москва',
            'end_location' => 'Казань',
            'distance_km' => 820,
            'duration_minutes' => 600,
            'region' => 'Поволжье',
            'road_type' => 'asphalt',
            'coordinates' => '55.75,37.62;55.79,49.12',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $post = Post::query()->where('name', 'Тестовый маршрут')->firstOrFail();
        $this->assertTrue($post->categories()->whereKey($routes->id)->exists());
        $this->assertDatabaseHas('post_routes', [
            'post_id' => $post->id,
            'start_location' => 'Москва',
            'end_location' => 'Казань',
            'distance_km' => 820,
        ]);
    }

    public function test_admin_routes_bulk_actions_and_map_markup(): void
    {
        $routes = Category::where('name', 'routes')->firstOrFail();
        $post = Post::factory()->for($this->admin)->create([
            'name' => 'Маршрут для массовых действий',
            'is_published' => false,
            'date_published' => null,
        ]);
        $post->categories()->attach($routes);
        PostRoute::query()->create([
            'post_id' => $post->id,
            'start_location' => 'Тверь',
            'end_location' => 'Торжок',
            'coordinates' => '56.86,35.90;57.04,34.96',
        ]);

        $this->actingAs($this->admin)->get(route('admin.routes'))
            ->assertOk()
            ->assertSee('data-routes-map', false)
            ->assertSee('admin-routes-bulk-form', false)
            ->assertSee('56.86,35.90', false);

        $this->actingAs($this->admin)->post(route('admin.routes.bulk'), [
            'ids' => [$post->id],
            'action' => 'archive',
        ])->assertRedirect();

        $this->assertNotNull($post->fresh()->archived_at);

        $this->actingAs($this->admin)->post(route('admin.routes.bulk'), [
            'ids' => [$post->id],
            'action' => 'restore',
        ])->assertRedirect();
        $this->assertNull($post->fresh()->archived_at);
    }
}
