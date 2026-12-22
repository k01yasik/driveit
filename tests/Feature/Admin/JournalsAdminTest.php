<?php

namespace Tests\Feature\Admin;

use App\Car;
use App\Category;
use App\Post;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class JournalsAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-22 12:00:00');
        (new \SeoTableSeeder())->run();

        $this->admin = $this->makeUser('m.orlov', 'Михаил', 'Орлов');
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->owner = $this->makeUser('a.vetrova', 'Алина', 'Ветрова');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_journal_tabs_are_real_and_filter_by_status(): void
    {
        $active = $this->makeCar('BMW', '330i', 'active');
        $pending = $this->makeCar('Audi', 'A4', 'pending');
        $hidden = $this->makeCar('Skoda', 'Octavia', 'hidden');
        $archived = $this->makeCar('Lada', 'Vesta', 'archived');

        $response = $this->actingAs($this->admin)->get(route('admin.journals'));
        $response->assertOk()
            ->assertSee('BMW 330i')
            ->assertSee('Audi A4')
            ->assertViewHas('tabs', function (array $tabs): bool {
                $byLabel = collect($tabs)->keyBy('label');

                return $byLabel['Все']['count'] === 4
                    && $byLabel['Активные']['count'] === 1
                    && $byLabel['Активные']['href'] === route('admin.journals', ['status' => 'active'])
                    && $byLabel['На проверке']['count'] === 1
                    && $byLabel['Скрытые']['count'] === 1
                    && $byLabel['В архиве']['count'] === 1
                    && $byLabel['Скрытые']['href'] === route('admin.journals', ['status' => 'hidden'])
                    && empty($byLabel['Скрытые']['disabled']);
            });

        $this->get(route('admin.journals', ['status' => 'hidden']))
            ->assertOk()
            ->assertSee('Skoda Octavia')
            ->assertDontSee('BMW 330i');

        $this->get(route('admin.journals', ['status' => 'archived']))
            ->assertOk()
            ->assertSee('Lada Vesta')
            ->assertDontSee('Audi A4');

        $this->get(route('admin.journals', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Audi A4')
            ->assertDontSee('BMW 330i');
    }

    public function test_admin_can_view_journal_and_change_status(): void
    {
        $car = $this->makeCar('BMW', '330i', 'active');
        $post = Post::factory()->for($this->owner)->create([
            'name' => 'Замена масла',
            'title' => 'Замена масла',
            'car_id' => $car->id,
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);

        $this->actingAs($this->admin)->get(route('admin.journals.show', ['car' => $car->id]))
            ->assertOk()
            ->assertSee('BMW 330i')
            ->assertSee('Алина Ветрова')
            ->assertSee('Замена масла')
            ->assertSee('Скрыть')
            ->assertSee('В архив');

        $this->post(route('admin.journals.status', ['car' => $car->id]), [
            'status' => 'hidden',
            'reason' => 'Скрыт по просьбе владельца',
        ])->assertRedirect()->assertSessionHas('admin_status');

        $car->refresh();
        $this->assertSame('hidden', $car->journal_status);
        $this->assertSame('Скрыт по просьбе владельца', $car->journal_reason);
        $this->assertSame($this->admin->id, (int) $car->journal_moderated_by);
        $this->assertNotNull($car->journal_moderated_at);
        $this->assertDatabaseHas('moderation_logs', ['action' => 'journal.hidden', 'subject_id' => $car->id]);

        $this->get(route('admin.journals.show', ['car' => $car->id]))
            ->assertOk()
            ->assertSee('Скрыт');

        $this->post(route('admin.journals.status', ['car' => $car->id]), ['status' => 'active'])->assertRedirect();
        $this->assertSame('active', $car->fresh()->journal_status);

        $this->post(route('admin.journals.status', ['car' => $car->id]), ['status' => 'unknown'])
            ->assertSessionHasErrors('status');
    }

    public function test_admin_can_bulk_moderate_journals(): void
    {
        $first = $this->makeCar('BMW', '330i', 'active');
        $second = $this->makeCar('Audi', 'A4', 'active');

        $this->actingAs($this->admin)->post(route('admin.journals.bulk'), [
            'ids' => [$first->id, $second->id],
            'action' => 'archived',
        ])->assertRedirect()->assertSessionHas('admin_status');

        $this->assertSame('archived', $first->fresh()->journal_status);
        $this->assertSame('archived', $second->fresh()->journal_status);
        $this->assertSame($this->admin->id, (int) $first->fresh()->journal_moderated_by);

        $this->post(route('admin.journals.bulk'), [
            'ids' => [$first->id],
            'action' => 'active',
        ])->assertRedirect();

        $this->assertSame('active', $first->fresh()->journal_status);
        $this->assertSame('archived', $second->fresh()->journal_status);

        $this->post(route('admin.journals.bulk'), [
            'ids' => [$first->id],
            'action' => 'delete',
        ])->assertSessionHasErrors('action');
    }

    public function test_admin_can_create_and_edit_journal(): void
    {
        $this->actingAs($this->admin)->get(route('admin.journals.create'))
            ->assertOk()
            ->assertSee('Создать бортжурнал')
            ->assertSee('name="owner_id"', false)
            ->assertSee('name="make"', false)
            ->assertSee('name="model"', false)
            ->assertSee('name="year"', false)
            ->assertSee('name="odometer_km"', false);

        $this->post(route('admin.journals.store'), [
            'owner_id' => $this->owner->id,
            'make' => 'Mazda',
            'model' => 'MX-5',
            'year' => 2019,
            'odometer_km' => 54000,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $car = Car::where('make', 'Mazda')->firstOrFail();
        $this->assertSame($this->owner->id, (int) $car->user_id);
        $this->assertSame('active', $car->journal_status);
        $this->assertSame(54000, (int) $car->odometer_km);
        $this->assertDatabaseHas('moderation_logs', ['action' => 'journal.created', 'subject_id' => $car->id]);

        $this->get(route('admin.journals.edit', ['car' => $car->id]))
            ->assertOk()
            ->assertSee('value="Mazda"', false)
            ->assertSee('value="MX-5"', false);

        $this->patch(route('admin.journals.update', ['car' => $car->id]), [
            'owner_id' => $this->owner->id,
            'make' => 'Mazda',
            'model' => 'MX-5 ND',
            'year' => 2020,
            'odometer_km' => 61000,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $car->refresh();
        $this->assertSame('MX-5 ND', $car->model);
        $this->assertSame(2020, $car->year);
        $this->assertSame(61000, (int) $car->odometer_km);

        $this->post(route('admin.journals.store'), [
            'owner_id' => 999999,
            'make' => '',
            'model' => '',
            'year' => 1800,
        ])->assertSessionHasErrors(['owner_id', 'make', 'model', 'year']);
    }

    public function test_hidden_or_archived_journal_hides_its_entries_on_public_site(): void
    {
        $car = $this->makeCar('BMW', '330i', 'active');
        $post = Post::factory()->for($this->owner)->create([
            'name' => 'Запись бортжурнала',
            'title' => 'Запись бортжурнала',
            'slug' => 'journal-entry-post',
            'car_id' => $car->id,
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);

        $this->get(route('posts.show', 'journal-entry-post'))->assertOk()->assertSee('Запись бортжурнала');

        $this->actingAs($this->admin)->post(route('admin.journals.status', ['car' => $car->id]), ['status' => 'hidden'])->assertRedirect();
        $this->get(route('posts.show', 'journal-entry-post'))->assertNotFound();
        $this->assertFalse($post->fresh()->isPublished());

        $this->post(route('admin.journals.status', ['car' => $car->id]), ['status' => 'archived'])->assertRedirect();
        $this->get(route('posts.show', 'journal-entry-post'))->assertNotFound();

        $this->post(route('admin.journals.status', ['car' => $car->id]), ['status' => 'active'])->assertRedirect();
        $this->get(route('posts.show', 'journal-entry-post'))->assertOk()->assertSee('Запись бортжурнала');

        // Записи без автомобиля не затронуты.
        $plain = Post::factory()->for($this->owner)->create([
            'name' => 'Обычная запись',
            'title' => 'Обычная запись',
            'slug' => 'plain-post',
            'is_published' => true,
            'date_published' => now()->subDay(),
        ]);
        $this->get(route('posts.show', 'plain-post'))->assertOk();
    }

    private function makeCar(string $make, string $model, string $status): Car
    {
        return Car::forceCreate([
            'user_id' => $this->owner->id,
            'make' => $make,
            'model' => $model,
            'year' => 2015,
            'odometer_km' => 100000,
            'journal_status' => $status,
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
            'avatar' => '/avatar.png',
            'public' => true,
            'first_name' => $first,
            'last_name' => $last,
        ]);

        return User::findOrFail($id);
    }
}
